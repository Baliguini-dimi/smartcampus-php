<?php

namespace App\Enums;

enum EnrolmentKind: string
{
    case Assigned = 'affecte';
    case Unassigned = 'non_affecte';

    public function label(): string
    {
        return match ($this) {
            self::Assigned => 'Affecté par l’État',
            self::Unassigned => 'Non affecté',
        };
    }
}
