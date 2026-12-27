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
    /** Money received before the school used SmartCampus. Only the import writes it. */
    case Opening = 'opening';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Espèces',
            self::Transfer => 'Virement',
            self::Wave => 'Wave',
            self::Orange => 'Orange Money',
            self::Mtn => 'MTN MoMo',
            self::Moov => 'Moov Money',
            self::Opening => 'Reprise',
        };
    }

    /** What a cashier may choose. @return list<self> */
    public static function atCounter(): array
    {
        return array_values(array_filter(self::cases(), fn (self $method) => $method !== self::Opening));
    }

    public function needsReference(): bool
    {
        return ! in_array($this, [self::Cash, self::Opening], true);
    }
}
