<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Received = 'received';
    case InReview = 'in_review';
    case Accepted = 'accepted';
    case Refused = 'refused';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Reçue',
            self::InReview => 'En étude',
            self::Accepted => 'Acceptée',
            self::Refused => 'Refusée',
        };
    }
}
