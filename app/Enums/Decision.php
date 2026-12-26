<?php

namespace App\Enums;

enum Decision: string
{
    case Validated = 'validated';
    case Resit = 'resit';
    case Insufficient = 'insufficient';
    case Incomplete = 'incomplete';

    public function label(): string
    {
        return match ($this) {
            self::Validated => 'Semestre validé',
            self::Resit => 'Deuxième session',
            self::Insufficient => 'Moyenne insuffisante',
            self::Incomplete => 'Notes incomplètes',
        };
    }
}
