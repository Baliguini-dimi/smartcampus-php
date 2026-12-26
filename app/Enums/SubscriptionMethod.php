<?php

namespace App\Enums;

enum SubscriptionMethod: string
{
    case Online = 'online';
    case Transfer = 'transfer';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Paiement en ligne',
            self::Transfer => 'Virement',
            self::Cash => 'Espèces',
        };
    }

    /** @return array<string, string> what the platform may record by hand */
    public static function manual(): array
    {
        return [self::Transfer->value => self::Transfer->label(), self::Cash->value => self::Cash->label()];
    }
}
