<?php

namespace App\Services\Schooling;

/** Ivorian numbers are stored as +225 and ten digits; foreign numbers keep their own country code. */
class Phone
{
    private const LOCAL = '(01|05|07|21|25|27)\d{8}';

    /** Null when the text is not a usable number. */
    public static function normalize(string $text): ?string
    {
        $number = preg_replace('/[\s.()-]+/', '', $text);
        $number = str_starts_with($number, '00') ? '+'.substr($number, 2) : $number;

        if (preg_match('/^(?:\+225)?('.self::LOCAL.')$/', $number, $parts)) {
            return '+225'.$parts[1];
        }

        return preg_match('/^\+(?!225)\d{8,15}$/', $number) ? $number : null;
    }

    /** Validation rule for any phone field. */
    public static function rule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (! is_string($value) || self::normalize($value) === null) {
                $fail('Numéro non reconnu : 10 chiffres pour la Côte d’Ivoire, ou + et l’indicatif du pays.');
            }
        };
    }
}
