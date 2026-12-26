<?php

namespace App\Models;

use App\Enums\SubscriptionPaymentStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/** One year of SmartCampus for a school. The price is fixed the day it is issued. */
class SubscriptionInvoice extends SchoolModel
{
    protected $casts = ['issued_on' => 'date', 'cancelled_at' => 'datetime'];

    protected static function booted(): void
    {
        parent::booted();
        static::deleting(fn () => throw new LogicException('An invoice is cancelled, never deleted.'));
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    /** @return array<int, int> amount by position; the setup fee is in the first one */
    public function amounts(): array
    {
        $amounts = Money::split($this->subscription_amount, $this->instalments);
        $amounts[0] += $this->setup_amount;

        return array_combine(range(1, $this->instalments), $amounts);
    }

    /** Months opened by each instalment. */
    public function months(): int
    {
        return intdiv(12, $this->instalments);
    }

    public function paidPositions(): array
    {
        return $this->payments->where('status', SubscriptionPaymentStatus::Paid)->pluck('position')->all();
    }

    /** The instalment to pay now, null when there is nothing left to pay. */
    public function nextPosition(): ?int
    {
        if ($this->cancelled_at) {
            return null;
        }

        return collect(range(1, $this->instalments))->diff($this->paidPositions())->first();
    }
}
