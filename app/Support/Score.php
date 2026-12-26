<?php

namespace App\Support;

/** Scores and averages are integers in hundredths: 12.75 is 1275. This class holds the only rounding rule. */
class Score
{
    public const MAX = 2000;

    /** Rounds half up. */
    public static function divide(int $numerator, int $denominator): int
    {
        return intdiv(2 * $numerator + $denominator, 2 * $denominator);
    }

    /** @param  iterable<array{0:int,1:int}>  $pairs  value and weight */
    public static function average(iterable $pairs): ?int
    {
        [$sum, $weights] = [0, 0];

        foreach ($pairs as [$value, $weight]) {
            $sum += $value * $weight;
            $weights += $weight;
        }

        return $weights > 0 ? self::divide($sum, $weights) : null;
    }

    /** Reads "12,5" or "12.75". Null when it is not a score between 0 and 20. */
    public static function parse(?string $text): ?int
    {
        $text = str_replace(',', '.', trim((string) $text));

        if (! preg_match('/^(\d{1,2})(?:\.(\d{1,2}))?$/', $text, $parts)) {
            return null;
        }

        $value = (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');

        return $value <= self::MAX ? $value : null;
    }

    public static function format(?int $value): string
    {
        return $value === null ? '–' : number_format($value / 100, 2, ',', '');
    }
}
