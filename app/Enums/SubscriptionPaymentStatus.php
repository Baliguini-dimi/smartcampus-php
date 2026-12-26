<?php

namespace App\Enums;

enum SubscriptionPaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    // Money arrived but opens nothing: paid twice, wrong amount or cancelled invoice. Someone decides.
    case ToReview = 'to_review';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Non confirmé',
            self::Paid => 'Payé',
            self::ToReview => 'À vérifier',
        };
    }
}
