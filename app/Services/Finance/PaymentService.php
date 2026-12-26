<?php

namespace App\Services\Finance;

use App\Enums\PaymentMethod;
use App\Models\ActivityLog;
use App\Models\CashSession;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /** Creates one receipt. The same token sent again returns the receipt already made. */
    public function record(Enrolment $enrolment, User $cashier, int $amount, PaymentMethod $method, ?string $reference, string $token): Payment
    {
        return DB::transaction(function () use ($enrolment, $cashier, $amount, $method, $reference, $token) {
            SchoolLock::acquire();

            if ($existing = Payment::where('submission_token', $token)->first()) {
                return $this->replay($existing, $enrolment, $amount);
            }

            $enrolment = Enrolment::with(['student', 'instalments', 'payments'])->findOrFail($enrolment->id);
            $this->checkAmount($amount, $enrolment->balance());
            $reference = $method === PaymentMethod::Cash ? null : trim((string) $reference);
            $sequence = (int) Payment::max('receipt_sequence') + 1;

            $payment = (new Payment)->forceFill([
                'enrolment_id' => $enrolment->id,
                'cash_session_id' => $method === PaymentMethod::Cash ? $this->openSessionOf($cashier)->id : null,
                'received_by' => $cashier->id,
                'receipt_sequence' => $sequence,
                'receipt_number' => sprintf('R-%d-%06d', now()->year, $sequence),
                'code' => Str::random(40),
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'active_reference' => $reference === null ? null : $this->checkReference($method, $reference),
                'submission_token' => $token,
                'paid_at' => now(),
            ]);
            $payment->save();

            ActivityLog::record('payment.create', sprintf(
                'Reçu %s : %s en %s, matricule %s',
                $payment->receipt_number, Money::format($amount), $method->label(), $enrolment->student->matricule,
            ));

            return $payment;
        });
    }

    private function replay(Payment $existing, Enrolment $enrolment, int $amount): Payment
    {
        if ($existing->enrolment_id !== $enrolment->id || $existing->amount !== $amount) {
            throw ValidationException::withMessages([
                'amount' => 'Ce formulaire a déjà servi pour le reçu '.$existing->receipt_number.'. Rechargez la page avant un nouvel encaissement.',
            ]);
        }

        return $existing;
    }

    private function checkAmount(int $amount, int $balance): void
    {
        if ($amount < 1) {
            throw ValidationException::withMessages(['amount' => 'Le montant doit être supérieur à zéro.']);
        }

        if ($amount > $balance) {
            throw ValidationException::withMessages([
                'amount' => $balance > 0
                    ? 'Le montant dépasse le reste dû : '.Money::format($balance).'.'
                    : 'Il ne reste rien à payer pour cette inscription.',
            ]);
        }
    }

    /** @return string the normalised reference, unique per method among receipts that are not cancelled */
    private function checkReference(PaymentMethod $method, string $reference): string
    {
        $normalised = mb_strtoupper(preg_replace('/\s+/u', '', $reference));

        if ($normalised === '') {
            throw ValidationException::withMessages(['reference' => 'La référence est obligatoire pour un paiement hors espèces.']);
        }

        $used = Payment::where('method', $method->value)->where('active_reference', $normalised)->first();

        if ($used) {
            throw ValidationException::withMessages(['reference' => 'Cette référence figure déjà sur le reçu '.$used->receipt_number.'.']);
        }

        return $normalised;
    }

    private function openSessionOf(User $cashier): CashSession
    {
        return CashSession::where('user_id', $cashier->id)->whereNull('closed_at')->first()
            ?? throw ValidationException::withMessages(['method' => 'Ouvrez votre caisse avant d’encaisser des espèces.']);
    }
}
