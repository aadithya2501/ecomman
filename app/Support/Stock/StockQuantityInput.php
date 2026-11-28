<?php

namespace App\Support\Stock;

use App\Models\Item;
use App\Support\Quantity;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Turns "3" + "box" from a stock form into positive base-unit milli-units, or a field error. */
final class StockQuantityInput
{
    public static function toBaseMilli(Item $item, string $quantity, string $unitChoice): int
    {
        $useAlt = $unitChoice === 'alt' && $item->altUnit !== null && $item->alt_unit_factor_milli;
        $unit = $useAlt ? $item->altUnit : $item->unit;

        try {
            $milli = Quantity::parse($quantity, $unit->allows_decimal);
            $base = $useAlt ? Quantity::toBase($milli, $item->alt_unit_factor_milli) : $milli;
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['quantity' => $unit->allows_decimal
                ? __('Enter a number with up to 3 decimals.')
                : __(':unit is counted in whole numbers.', ['unit' => $unit->name])]);
        }

        if ($base <= 0) {
            throw ValidationException::withMessages(['quantity' => __('Enter a number above zero.')]);
        }

        if (! $item->unit->allows_decimal && $base % 1000 !== 0) {
            throw ValidationException::withMessages(['quantity' => __(':unit is counted in whole numbers.', ['unit' => $item->unit->name])]);
        }

        return $base;
    }
}
