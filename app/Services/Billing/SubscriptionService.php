<?php

namespace App\Services\Billing;

use App\Enums\SubscriptionMethod;
use App\Enums\SubscriptionPaymentStatus as Status;
use App\Models\ActivityLog;
use App\Models\School;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\Finance\SchoolLock;
use App\Support\CurrentSchool;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Invoices of a school and what their payment opens. Every method works in the current school. */
class SubscriptionService
{
    public const INSTALMENTS = [1, 3];

    public function __construct(private SubscriptionPrice $price, private PaymentGateway $gateway, private CurrentSchool $current) {}

    /** The invoice still to pay, if there is one. */
    public function openInvoice(): ?SubscriptionInvoice
    {
        return SubscriptionInvoice::with('payments')->whereNull('cancelled_at')->latest('id')->get()
            ->first(fn (SubscriptionInvoice $invoice) => $invoice->nextPosition() !== null);
    }

    public function issue(User $director, int $instalments): SubscriptionInvoice
    {
        return DB::transaction(function () use ($director, $instalments) {
            SchoolLock::acquire();
            $school = $this->school();

            if ($this->openInvoice()) {
                throw ValidationException::withMessages(['instalments' => 'Une facture attend déjà son paiement.']);
            }

            if (! $school->canRenew()) {
                throw ValidationException::withMessages(['instalments' => 'Il est trop tôt pour renouveler l’abonnement.']);
            }

            $sequence = (int) SubscriptionInvoice::withoutGlobalScope('school')->lockForUpdate()->max('sequence') + 1;
            $invoice = SubscriptionInvoice::create([
                ...$this->price->for($school),
                'issued_by' => $director->id,
                'sequence' => $sequence,
                'number' => sprintf('SC-%d-%05d', now()->year, $sequence),
                'instalments' => $instalments,
                'issued_on' => today(),
            ]);
            ActivityLog::record('billing.issued', "Facture {$invoice->number} : ".Money::format($invoice->total), $school->id);

            return $invoice;
        });
    }

    /** Only while nothing is paid. Money arriving later on this invoice is set aside for review. */
    public function cancel(SubscriptionInvoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            SchoolLock::acquire();
            $invoice = SubscriptionInvoice::with('payments')->findOrFail($invoice->id);

            if ($invoice->cancelled_at || $invoice->paidPositions()) {
                throw ValidationException::withMessages(['invoice' => 'Cette facture ne peut plus être annulée.']);
            }

            $invoice->update(['cancelled_at' => now()]);
            ActivityLog::record('billing.cancelled', "Facture {$invoice->number} annulée", $invoice->school_id);
        });
    }

    /** @return string|null address of the payment page, null when an earlier attempt turns out to be paid */
    public function startOnline(SubscriptionInvoice $invoice, User $director, ?string $method = null): ?string
    {
        // Someone who paid without coming back must not pay again.
        if ($this->checkPending($invoice)) {
            return null;
        }

        $payment = DB::transaction(function () use ($invoice) {
            SchoolLock::acquire();
            $payment = $this->attempt(SubscriptionInvoice::with('payments')->findOrFail($invoice->id), SubscriptionMethod::Online);

            if ($this->gateway->maximum() !== null && $payment->amount > $this->gateway->maximum()) {
                throw ValidationException::withMessages(['payment' => 'Ce montant dépasse la limite du paiement en ligne.']);
            }

            return $payment;
        });

        $page = $this->gateway->open($payment->reference, $payment->amount, $director->email, route('billing.return'), $method);
        // Kept before the person leaves, otherwise their money could not be found again.
        $payment->update(['provider_token' => $page['token']]);

        return $page['url'];
    }

    /** Asks the provider about unfinished attempts. @return bool true when one of them is now paid */
    public function checkPending(SubscriptionInvoice $invoice): bool
    {
        $pending = $invoice->payments()->where('status', Status::Pending)->where('method', SubscriptionMethod::Online)
            ->where('created_at', '>', now()->subDays(3))->latest('id')->limit(5)->get();

        return $pending->filter(fn (SubscriptionPayment $payment) => $this->confirm($payment)->status === Status::Paid)->isNotEmpty();
    }

    /** Safe to call many times: the return page and the message of the provider both come here. */
    public function confirm(SubscriptionPayment $payment): SubscriptionPayment
    {
        if ($payment->status !== Status::Pending) {
            return $payment;
        }

        // Asked before the transaction, so that no row stays locked during a slow answer.
        $answer = $this->gateway->find($payment->reference, $payment->provider_token);

        if (! $answer->isPaid) {
            return $payment;
        }

        return $this->settle($payment, $answer->amount === $payment->amount && $answer->currency === 'XOF', [
            'provider_reference' => $answer->id,
            'channel' => $answer->channel,
            'paid_at' => $answer->paidAt ?? now(),
        ]);
    }

    /** A transfer or cash, seen by the platform on its own account. */
    public function recordManually(SubscriptionInvoice $invoice, User $administrator, SubscriptionMethod $method, string $reference, CarbonInterface $paidAt): SubscriptionPayment
    {
        return DB::transaction(function () use ($invoice, $administrator, $method, $reference, $paidAt) {
            SchoolLock::acquire();
            $payment = $this->attempt(SubscriptionInvoice::with('payments')->findOrFail($invoice->id), $method);

            return $this->settle($payment, true, [
                'provider_reference' => $reference, 'paid_at' => $paidAt, 'recorded_by' => $administrator->id,
            ]);
        });
    }

    private function attempt(SubscriptionInvoice $invoice, SubscriptionMethod $method): SubscriptionPayment
    {
        $position = $invoice->nextPosition()
            ?? throw ValidationException::withMessages(['invoice' => 'Il ne reste rien à payer sur cette facture.']);

        return $invoice->payments()->create([
            'position' => $position,
            'amount' => $invoice->amounts()[$position],
            'method' => $method,
            'status' => Status::Pending,
            'reference' => 'SC-'.Str::random(32),
        ]);
    }

    /** Counts the money once, then opens the months it pays for. */
    private function settle(SubscriptionPayment $payment, bool $isExpectedAmount, array $details): SubscriptionPayment
    {
        return DB::transaction(function () use ($payment, $isExpectedAmount, $details) {
            SchoolLock::acquire();
            $payment = SubscriptionPayment::findOrFail($payment->id);

            if ($payment->status !== Status::Pending) {
                return $payment;
            }

            $invoice = SubscriptionInvoice::with('payments')->findOrFail($payment->subscription_invoice_id);

            if (! $isExpectedAmount || $invoice->nextPosition() !== $payment->position) {
                $payment->update([...$details, 'status' => Status::ToReview]);
                ActivityLog::record('billing.review', "Paiement à vérifier sur la facture {$invoice->number}", $payment->school_id);

                return $payment;
            }

            $school = $this->school();
            $from = $school->nextPeriodStart();
            $until = $from->copy()->addMonthsNoOverflow($invoice->months())->subDay();
            $payment->update([
                ...$details, 'status' => Status::Paid, 'settled_position' => $payment->position,
                'covers_from' => $from, 'covers_until' => $until,
            ]);
            $school->update(['subscription_expires_on' => $until]);
            ActivityLog::record('billing.paid', sprintf('Facture %s : %s reçus, accès jusqu’au %s',
                $invoice->number, Money::format($payment->amount), $until->format('d/m/Y')), $school->id);

            return $payment;
        });
    }

    /** Read again: the copy of the request may be older than the lock. */
    private function school(): School
    {
        return School::findOrFail($this->current->id());
    }
}
