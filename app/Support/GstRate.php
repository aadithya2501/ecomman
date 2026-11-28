<?php

namespace App\Support;

/** GST rates are stored in basis points (18% = 1800). */
final class GstRate
{
    public static function label(int $basisPoints): string
    {
        $fraction = rtrim(str_pad((string) ($basisPoints % 100), 2, '0', STR_PAD_LEFT), '0');

        return intdiv($basisPoints, 100).($fraction === '' ? '' : '.'.$fraction).'%';
    }

    /** @return array<int, string> basis points => label, for selects */
    public static function options(): array
    {
        return collect(config('gst.rates_bp'))->mapWithKeys(fn (int $bp) => [$bp => self::label($bp)])->all();
    }
}
