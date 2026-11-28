<?php

namespace App\Support;

use InvalidArgumentException;

/** Rupee amounts are integer paise everywhere; this converts at the edges. */
final class Money
{
    private const MAX_RUPEE_DIGITS = 12;

    /** "1,250.50", "₹1250", " 99 " → paise. Blank → null. */
    public static function parse(?string $input): ?int
    {
        if ($input === null || trim($input) === '') {
            return null;
        }

        $clean = str_replace(['₹', ',', ' ', "\u{00A0}"], '', trim($input));

        if (! preg_match('/^(\d{1,'.self::MAX_RUPEE_DIGITS.'})(?:\.(\d{1,2}))?$/', $clean, $m)) {
            throw new InvalidArgumentException("Not a valid amount: {$input}");
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    }

    /** Paise → "₹1,23,456.50". Null → "—". */
    public static function format(?int $paise): string
    {
        if ($paise === null) {
            return '—';
        }

        $sign = $paise < 0 ? '-' : '';
        $abs = abs($paise);

        return $sign.'₹'.IndianNumber::group((string) intdiv($abs, 100)).'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Paise → "1250.50" for a form field (no grouping, so it parses back). */
    public static function toInput(?int $paise): string
    {
        return $paise === null ? '' : intdiv($paise, 100).'.'.str_pad((string) ($paise % 100), 2, '0', STR_PAD_LEFT);
    }
}
