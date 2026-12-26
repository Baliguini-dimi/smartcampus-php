<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Transfer = 'transfer';
    case Wave = 'wave';
    case Orange = 'orange';
    case Mtn = 'mtn';
    case Moov = 'moov';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Espèces',
            self::Transfer => 'Virement',
            self::Wave => 'Wave',
            self::Orange => 'Orange Money',
            self::Mtn => 'MTN MoMo',
            self::Moov => 'Moov Money',
        };
    }
}
