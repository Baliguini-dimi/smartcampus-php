<?php

namespace App\Services\Finance;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Two people: one asks, another confirms or refuses. The receipt keeps its number.
 * A closed cash session is never rewritten: a later cancellation shows in its history, with its date.
 */
class CancellationService
{
    public function request(Payment $payment, User $requester, string $reason): Payment
    {
        return $this->locked($payment, function (Payment $payment) use ($requester, $reason) {
            if ($payment->cancel_requested_at !== null) {
                $this->fail('Une demande d’annulation attend déjà une réponse.');
            }

            $payment->forceFill([
                'cancel_reason' => $reason,
                'cancel_requested_at' => now(),
                'cancel_requested_by' => $requester->id,
            ])->save();

            ActivityLog::record('payment.cancel_requested', "Annulation demandée pour le reçu {$payment->receipt_number} : $reason");
        });
    }

    public function confirm(Payment $payment, User $approver): Payment
    {
        return $this->locked($payment, function (Payment $payment) use ($approver) {
            $this->checkPending($payment, $approver);

            $payment->forceFill(['cancelled_at' => now(), 'cancelled_by' => $approver->id, 'active_reference' => null])->save();

            ActivityLog::record('payment.cancelled', "Reçu {$payment->receipt_number} annulé");
        });
    }

    /** The request disappears from the receipt; the activity log keeps it. */
    public function refuse(Payment $payment, User $approver): Payment
    {
        return $this->locked($payment, function (Payment $payment) use ($approver) {
            $this->checkPending($payment, $approver);
            $reason = $payment->cancel_reason;

            $payment->forceFill(['cancel_reason' => null, 'cancel_requested_at' => null, 'cancel_requested_by' => null])->save();

            ActivityLog::record('payment.cancel_refused', "Annulation refusée pour le reçu {$payment->receipt_number}. Motif demandé : $reason");
        });
    }

    private function locked(Payment $payment, callable $change): Payment
    {
        return DB::transaction(function () use ($payment, $change) {
            SchoolLock::acquire();
            $fresh = Payment::findOrFail($payment->id);

            if ($fresh->cancelled_at !== null) {
                $this->fail('Ce reçu est déjà annulé.');
            }

            $change($fresh);

            return $fresh;
        });
    }

    private function checkPending(Payment $payment, User $approver): void
    {
        if ($payment->cancel_requested_at === null) {
            $this->fail('Aucune demande d’annulation n’est en attente pour ce reçu.');
        }

        if ($payment->cancel_requested_by === $approver->id) {
            $this->fail('Une autre personne doit répondre à votre demande.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['cancellation' => $message]);
    }
}
