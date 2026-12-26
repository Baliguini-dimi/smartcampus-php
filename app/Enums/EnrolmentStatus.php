<?php

namespace App\Enums;

enum EnrolmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Suspended = 'suspended';
    case Withdrawn = 'withdrawn';
    case Graduated = 'graduated';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'À compléter',
            self::Confirmed => 'Inscrit',
            self::Suspended => 'Suspendu',
            self::Withdrawn => 'Abandon',
            self::Graduated => 'Diplômé',
        };
    }
}
