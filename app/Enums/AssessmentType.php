<?php

namespace App\Enums;

enum AssessmentType: string
{
    case Continuous = 'continuous';
    case Exam = 'exam';
    case Resit = 'resit';

    public function label(): string
    {
        return match ($this) {
            self::Continuous => 'Contrôle continu',
            self::Exam => 'Examen',
            self::Resit => 'Deuxième session',
        };
    }
}
