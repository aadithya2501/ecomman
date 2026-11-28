<?php

namespace App\Support;

/** Indian digit grouping: the last three digits, then pairs (12,34,567). */
final class IndianNumber
{
    public static function group(string $digits): string
    {
        if (strlen($digits) <= 3) {
            return $digits;
        }

        $last3 = substr($digits, -3);
        $rest = substr($digits, 0, -3);
        $pairs = str_split(strrev($rest), 2);

        return strrev(implode(',', $pairs)).','.$last3;
    }
}
