<?php

namespace App\Http\Controllers\Billing;

use App\Enums\SubscriptionPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Services\Billing\GatewayUnavailable;
use App\Services\Billing\PaymentGateway;
use App\Services\Billing\SubscriptionPrice;
use App\Services\Billing\SubscriptionService;
use App\Services\Finance\AmountInWords;
use App\Services\PdfService;
use App\Support\CurrentSchool;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The subscription of the school, for its direction. Open even when the school is read-only. */
class SubscriptionController extends Controller
{
    private const UNAVAILABLE = 'Le paiement en ligne ne répond pas. Réessayez dans quelques minutes. Si vous avez déjà payé, ne payez pas une seconde fois.';

    public function __construct(private SubscriptionService $subscriptions, private PaymentGateway $gateway) {}

    public function index(SubscriptionPrice $price, CurrentSchool $current)
    {
        $school = $current->get();
        $open = $this->subscriptions->openInvoice();

        return view('billing.index', [
            'school' => $school,
            'open' => $open,
            'quote' => $open ? null : $price->for($school),
            'invoices' => SubscriptionInvoice::with('payments')->latest('id')->paginate(10),
            'isOnline' => $this->gateway->isReady(),
            'isTest' => $this->gateway->isTest(),
            'provider' => $this->gateway->name(),
            'methods' => $this->gateway->methods(),
            'maximum' => $this->gateway->maximum(),
        ]);
    }

    public function issue(Request $request)
    {
        $data = $request->validate(['instalments' => ['required', 'integer', Rule::in(SubscriptionService::INSTALMENTS)]]);
        $invoice = $this->subscriptions->issue($request->user(), (int) $data['instalments']);

        return redirect()->route('billing.index')->with('success', "Facture {$invoice->number} créée.");
    }

    public function cancel(SubscriptionInvoice $invoice)
    {
        $this->subscriptions->cancel($invoice);

        return redirect()->route('billing.index')->with('success', 'Facture annulée.');
    }

    public function pay(Request $request, SubscriptionInvoice $invoice)
    {
        $methods = array_keys($this->gateway->methods());
        $data = $request->validate(['method' => $methods ? ['required', 'string', Rule::in($methods)] : ['exclude']]);

        try {
            $url = $this->subscriptions->startOnline($invoice, $request->user(), $data['method'] ?? null);
        } catch (GatewayUnavailable $exception) {
            report($exception);

            return back()->withErrors(['payment' => self::UNAVAILABLE]);
        }

        return $url ? redirect()->away($url) : redirect()->route('billing.index')->with('success', 'Votre paiement précédent est confirmé.');
    }

    /** The person comes back from the payment page. The address proves nothing: the provider is asked. */
    public function return(Request $request)
    {
        $payment = SubscriptionPayment::where('reference', (string) $request->query('reference'))->firstOrFail();

        return $this->tell(fn () => $this->subscriptions->confirm($payment)->status);
    }

    public function check(SubscriptionInvoice $invoice)
    {
        return $this->tell(fn () => $this->subscriptions->checkPending($invoice) ? SubscriptionPaymentStatus::Paid : SubscriptionPaymentStatus::Pending);
    }

    public function document(SubscriptionInvoice $invoice, PdfService $pdf, CurrentSchool $current)
    {
        $invoice->load('payments');

        return $pdf->response($pdf->render('pdf.subscription-invoice', [
            'invoice' => $invoice, 'school' => $current->get(), 'words' => AmountInWords::francs($invoice->total),
        ]), $invoice->number);
    }

    /** @param callable(): SubscriptionPaymentStatus $answer */
    private function tell(callable $answer)
    {
        $page = redirect()->route('billing.index');

        try {
            return match ($answer()) {
                SubscriptionPaymentStatus::Paid => $page->with('success', 'Paiement confirmé. Merci.'),
                SubscriptionPaymentStatus::ToReview => $page->withErrors(['payment' => 'Paiement reçu, mais il doit être vérifié par la plateforme. Ne payez pas une seconde fois.']),
                SubscriptionPaymentStatus::Pending => $page->with('status', 'Le paiement n’est pas encore confirmé. S’il a été débité, attendez quelques minutes puis touchez « Vérifier mon paiement ».'),
            };
        } catch (GatewayUnavailable $exception) {
            report($exception);

            return $page->withErrors(['payment' => self::UNAVAILABLE]);
        }
    }
}
