<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class Payment extends SchoolModel
{
    protected $casts = [
        'method' => PaymentMethod::class,
        'paid_at' => 'datetime',
        'cancel_requested_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        parent::booted();
        static::deleting(fn () => throw new LogicException('A receipt is cancelled, never deleted.'));
    }

    public function enrolment(): BelongsTo
    {
        return $this->belongsTo(Enrolment::class);
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancel_requested_by');
    }
}
