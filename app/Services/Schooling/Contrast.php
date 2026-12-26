<?php

namespace App\Services\Schooling;

/** WCAG contrast ratio between two "#RRGGBB" colours. */
class Contrast
{
    public static function ratio(string $first, string $second): float
    {
        [$light, $dark] = [self::luminance($first), self::luminance($second)];

        if ($dark > $light) {
            [$light, $dark] = [$dark, $light];
        }

        return ($light + 0.05) / ($dark + 0.05);
    }

    private static function luminance(string $color): float
    {
        $channels = array_map(function (string $hex) {
            $value = hexdec($hex) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($color, '#'), 2));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
