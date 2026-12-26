<?php

namespace App\Services\Finance;

use InvalidArgumentException;

/** French words for a whole amount of francs, traditional spelling. */
class AmountInWords
{
    private const UNITS = [
        'zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix',
        'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf',
    ];

    private const TENS = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante'];

    /** "un million de francs CFA", "deux cents francs CFA". */
    public static function francs(int $amount): string
    {
        $words = self::convert($amount);
        $link = $amount >= 1_000_000 && $amount % 1_000_000 === 0 ? ' de' : '';

        return $words.$link.($amount > 1 ? ' francs CFA' : ' franc CFA');
    }

    public static function convert(int $number): string
    {
        if ($number < 0 || $number > 999_999_999_999) {
            throw new InvalidArgumentException('Amount out of range.');
        }

        if ($number === 0) {
            return self::UNITS[0];
        }

        $words = [];

        foreach ([1_000_000_000 => 'milliard', 1_000_000 => 'million'] as $size => $name) {
            if ($count = intdiv($number, $size) % 1000) {
                $words[] = self::belowThousand($count, final: true).' '.$name.($count > 1 ? 's' : '');
            }
        }

        if ($thousands = intdiv($number, 1000) % 1000) {
            // "mille" never takes an s, and "cent" and "vingt" stay singular before it.
            $words[] = $thousands === 1 ? 'mille' : self::belowThousand($thousands, final: false).' mille';
        }

        if ($rest = $number % 1000) {
            $words[] = self::belowThousand($rest, final: true);
        }

        return implode(' ', $words);
    }

    private static function belowThousand(int $number, bool $final): string
    {
        [$hundreds, $rest] = [intdiv($number, 100), $number % 100];
        $words = [];

        if ($hundreds === 1) {
            $words[] = 'cent';
        } elseif ($hundreds > 1) {
            $words[] = self::UNITS[$hundreds].' cent'.($rest === 0 && $final ? 's' : '');
        }

        if ($rest > 0) {
            $words[] = self::belowHundred($rest, $final);
        }

        return implode(' ', $words);
    }

    private static function belowHundred(int $number, bool $final): string
    {
        if ($number < 20) {
            return self::UNITS[$number];
        }

        if ($number >= 80) {
            $rest = $number - 80;

            return $rest === 0 ? 'quatre-vingt'.($final ? 's' : '') : 'quatre-vingt-'.self::UNITS[$rest];
        }

        // 70 to 79 are built on sixty: soixante-dix, soixante et onze.
        $ten = $number >= 70 ? 6 : intdiv($number, 10);
        $rest = $number - $ten * 10;

        if ($rest === 0) {
            return self::TENS[$ten];
        }

        $link = $rest === 1 || $rest === 11 ? ' et ' : '-';

        return self::TENS[$ten].$link.self::UNITS[$rest];
    }
}
