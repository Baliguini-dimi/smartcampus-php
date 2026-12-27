<?php

namespace App\Http\Controllers\Finance;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Services\Finance\CashService;
use App\Services\Finance\PaymentService;
use App\Services\Finance\ReceiptService;
use App\Services\Finance\StudentAccount;
use App\Services\PdfService;
use App\Support\CurrentSchool;
use App\Support\InSchool;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    private const DETAILS = ['student', 'level.program', 'academicYear', 'instalments', 'payments'];

    public function index(Request $request, StudentAccount $accounts)
    {
        $term = mb_substr($request->string('q')->trim()->value(), 0, 100);

        return view('finance.index', [
            'term' => $term,
            'results' => $accounts->search($term),
            'pending' => Payment::with(['enrolment.student', 'requester'])
                ->whereNotNull('cancel_requested_at')->whereNull('cancelled_at')->oldest('cancel_requested_at')->get(),
            'payments' => Payment::with('enrolment.student')->latest('receipt_sequence')->paginate(15)->withQueryString(),
        ]);
    }

    /** Read only, for those who do not collect. */
    public function account(Enrolment $enrolment, StudentAccount $accounts)
    {
        $enrolment->load(self::DETAILS);

        return view('finance.account', ['enrolment' => $enrolment, 'situation' => $accounts->situation($enrolment)]);
    }

    public function create(Request $request, StudentAccount $accounts, CashService $cash)
    {
        if (! $request->filled('enrolment')) {
            return redirect()->route('payments.index');
        }

        $enrolment = Enrolment::with(self::DETAILS)->findOrFail($request->integer('enrolment'));

        return view('finance.create', [
            'enrolment' => $enrolment,
            'situation' => $accounts->situation($enrolment),
            'session' => $cash->current($request->user()),
            'methods' => collect(PaymentMethod::atCounter())->mapWithKeys(fn ($method) => [$method->value => $method->label()])->all(),
            'token' => Str::random(40),
        ]);
    }

    public function store(Request $request, PaymentService $payments)
    {
        // People type "200 000".
        $request->merge(['amount' => preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', (string) $request->input('amount'))]);

        $data = $request->validate([
            'enrolment_id' => ['required', 'integer', InSchool::exists('enrolments')],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'method' => ['required', Rule::enum(PaymentMethod::class)->only(PaymentMethod::atCounter())],
            'reference' => ['nullable', 'string', 'max:80', 'required_unless:method,'.PaymentMethod::Cash->value],
            'submission_token' => ['required', 'string', 'size:40', 'alpha_num'],
        ], ['reference.required_unless' => 'La référence est obligatoire pour un paiement hors espèces.'], ['amount' => 'montant', 'method' => 'moyen de paiement']);

        $payment = $payments->record(
            Enrolment::findOrFail($data['enrolment_id']), $request->user(), (int) $data['amount'],
            PaymentMethod::from($data['method']), $data['reference'] ?? null, $data['submission_token'],
        );

        return redirect()->route('payments.show', $payment)->with('success', "Paiement enregistré. Reçu {$payment->receipt_number}.");
    }

    public function show(Payment $payment, CurrentSchool $school)
    {
        $payment->load(['enrolment.student', 'enrolment.level.program', 'receiver', 'requester']);

        return view('finance.show', [
            'payment' => $payment,
            'canceller' => $payment->cancelled_by ? $school->get()->users()->find($payment->cancelled_by) : null,
        ]);
    }

    public function receipt(Payment $payment, ReceiptService $receipts, PdfService $pdf)
    {
        return $pdf->response($receipts->pdf($payment), 'recu '.$payment->receipt_number);
    }
}
