<?php

namespace App\Services\Grading;

use App\Models\Grade;
use App\Support\Score;

/** One cell of a grade sheet: a score, an absence, an excused absence, or nothing yet. */
class Mark
{
    public const STATUSES = ['absent', 'excused'];

    /**
     * Reads what a person typed. Returns null when the cell is empty.
     *
     * @return array{score:?int, is_absent:bool, is_excused:bool}|null
     *
     * @throws \InvalidArgumentException with a message for the person
     */
    public static function read(?string $value, ?string $status): ?array
    {
        $value = trim((string) $value);

        if (in_array($status, self::STATUSES, true)) {
            if ($value !== '') {
                throw new \InvalidArgumentException('Une note et une absence à la fois : gardez l’une des deux.');
            }

            return ['score' => null, 'is_absent' => true, 'is_excused' => $status === 'excused'];
        }

        if ($value === '') {
            return null;
        }

        $score = Score::parse($value);

        if ($score === null) {
            throw new \InvalidArgumentException('Note entre 0 et 20, avec deux décimales au plus.');
        }

        return ['score' => $score, 'is_absent' => false, 'is_excused' => false];
    }

    /** Value used by the calculator. Null means "still missing". */
    public static function score(?Grade $grade): ?int
    {
        return match (true) {
            $grade === null, $grade->is_excused => null,
            $grade->is_absent => 0,
            default => $grade->score,
        };
    }

    public static function status(?Grade $grade): string
    {
        return match (true) {
            (bool) $grade?->is_excused => 'excused',
            (bool) $grade?->is_absent => 'absent',
            default => '',
        };
    }

    public static function label(?Grade $grade): string
    {
        return match (self::status($grade)) {
            'excused' => 'Absent justifié',
            'absent' => 'Absent',
            default => Score::format($grade?->score),
        };
    }
}
