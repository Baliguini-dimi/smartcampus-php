<?php

namespace App\Support;

/** Amounts are whole F CFA. */
class Money
{
    public static function format(int $amount): string
    {
        return number_format($amount, 0, ',', "\u{202F}")."\u{00A0}F\u{00A0}CFA";
    }

    /** Splits a total; the remainder goes to the last part. @return list<int> */
    public static function split(int $total, int $parts): array
    {
        $share = intdiv($total, $parts);
        $amounts = array_fill(0, $parts, $share);
        $amounts[$parts - 1] += $total - $share * $parts;

        return $amounts;
    }
}
