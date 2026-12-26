<?php

namespace App\Services\Finance;

use App\Enums\PaymentMethod;
use App\Models\ActivityLog;
use App\Models\CashSession;
use App\Models\User;
use App\Support\Money;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashService
{
    public function current(User $user): ?CashSession
    {
        return CashSession::where('user_id', $user->id)->whereNull('closed_at')->first();
    }

    /** Opening amount plus the cash receipts that are not cancelled. */
    public function expected(CashSession $session): int
    {
        return $session->opening_amount + (int) $session->payments()
            ->where('method', PaymentMethod::Cash->value)
            ->whereNull('cancelled_at')
            ->sum('amount');
    }

    public function open(User $user, int $openingAmount): CashSession
    {
        return DB::transaction(function () use ($user, $openingAmount) {
            SchoolLock::acquire();

            if ($this->current($user)) {
                $this->fail('opening_amount', 'Votre caisse est déjà ouverte.');
            }

            $session = (new CashSession)->forceFill([
                'user_id' => $user->id, 'opened_at' => now(), 'opening_amount' => $openingAmount,
            ]);
            $session->save();

            ActivityLog::record('cash.open', 'Caisse ouverte avec un fond de '.Money::format($openingAmount));

            return $session;
        });
    }

    /** A person closes only their own session. The id protects against an old page left open. */
    public function close(User $user, int $sessionId, int $countedAmount, ?string $note): CashSession
    {
        return DB::transaction(function () use ($user, $sessionId, $countedAmount, $note) {
            SchoolLock::acquire();
            $session = $this->current($user);

            if ($session?->id !== $sessionId) {
                $this->fail('counted_amount', 'Cette caisse est déjà clôturée.');
            }

            $expected = $this->expected($session);
            $note = trim((string) $note) ?: null;
            $difference = $countedAmount - $expected;

            if ($difference !== 0 && $note === null) {
                $this->fail('note', 'Expliquez l’écart de '.Money::format($difference).' dans la note.');
            }

            $session->forceFill([
                'closed_at' => now(), 'expected_amount' => $expected, 'counted_amount' => $countedAmount, 'note' => $note,
            ])->save();

            ActivityLog::record('cash.close', sprintf(
                'Caisse clôturée : attendu %s, compté %s', Money::format($expected), Money::format($countedAmount),
            ));

            return $session;
        });
    }

    /** Sessions of the school, newest first, with the receipts cancelled after their closing. */
    public function history(int $perPage = 20): LengthAwarePaginator
    {
        $cancelledLater = fn ($query) => $query
            ->where('method', PaymentMethod::Cash->value)
            ->whereColumn('payments.cancelled_at', '>', 'cash_sessions.closed_at');

        return CashSession::with('user')
            ->withSum(['payments as cancelled_later' => $cancelledLater], 'amount')
            ->withMax(['payments as cancelled_later_at' => $cancelledLater], 'cancelled_at')
            ->latest('opened_at')->latest('id')
            ->paginate($perPage);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
