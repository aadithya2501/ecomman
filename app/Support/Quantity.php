<?php

namespace App\Support;

use InvalidArgumentException;

/** Quantities are integer thousandths of the base unit (2.5 m = 2500). */
final class Quantity
{
    private const MAX_WHOLE_DIGITS = 12;

    public static function parse(string $input, bool $allowDecimal): int
    {
        if (! preg_match('/^(-)?(\d{1,'.self::MAX_WHOLE_DIGITS.'})(?:\.(\d{1,3}))?$/', trim($input), $m)) {
            throw new InvalidArgumentException("Not a valid quantity: {$input}");
        }

        $fraction = (int) str_pad($m[3] ?? '', 3, '0');

        if (! $allowDecimal && $fraction !== 0) {
            throw new InvalidArgumentException('This unit only takes whole numbers.');
        }

        $milli = (int) $m[2] * 1000 + $fraction;

        return ($m[1] ?? '') === '-' ? -$milli : $milli;
    }

    /** 2500 → "2.5", 3000 → "3", 1234567000 → "12,34,567". */
    public static function format(int $milli): string
    {
        $sign = $milli < 0 ? '-' : '';
        $abs = abs($milli);
        $fraction = rtrim(str_pad((string) ($abs % 1000), 3, '0', STR_PAD_LEFT), '0');

        return $sign.IndianNumber::group((string) intdiv($abs, 1000)).($fraction === '' ? '' : '.'.$fraction);
    }

    /** Milli-units → "1234567.5" for a form field (no grouping, so it parses back). */
    public static function toInput(?int $milli): string
    {
        return $milli === null ? '' : str_replace(',', '', self::format($milli));
    }

    /** Converts a quantity in an alternate unit to the base unit; $factorMilli = base milli-units per 1 alternate unit. */
    public static function toBase(int $milli, int $factorMilli): int
    {
        $product = $milli * $factorMilli;

        if ($product % 1000 !== 0) {
            throw new InvalidArgumentException('That quantity does not convert exactly to the base unit.');
        }

        return intdiv($product, 1000);
    }
}
