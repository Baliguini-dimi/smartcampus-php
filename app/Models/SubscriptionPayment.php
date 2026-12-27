<?php

namespace App\Models;

use App\Enums\SubscriptionMethod;
use App\Enums\SubscriptionPaymentStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One attempt to pay an instalment. A person who gives up and starts again makes a second one. */
class SubscriptionPayment extends SchoolModel
{
    protected $casts = [
        'method' => SubscriptionMethod::class,
        'status' => SubscriptionPaymentStatus::class,
        'paid_at' => 'datetime',
        'covers_from' => 'date',
        'covers_until' => 'date',
    ];

    protected static function booted(): void
    {
        parent::booted();
        static::deleting(fn () => throw new LogicException('A payment is never deleted.'));
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id');
    }
}
