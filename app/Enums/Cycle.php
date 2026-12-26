<?php

namespace App\Enums;

enum Cycle: string
{
    case Bts = 'bts';
    case Bachelor = 'licence';
    case Master = 'master';

    public function label(): string
    {
        return match ($this) {
            self::Bts => 'BTS',
            self::Bachelor => 'Licence',
            self::Master => 'Master',
        };
    }
}
