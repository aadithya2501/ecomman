<?php

namespace App\Actions\Catalogue;

use App\Models\Business;
use App\Models\Category;
use App\Models\Unit;

/** Gives a shop its business type's default units and categories. Only adds what's missing. */
final class ApplyCatalogPreset
{
    public function handle(Business $business): void
    {
        $type = $business->type();

        foreach ($type->defaultUnits as $code) {
            [$name, $allowsDecimal] = config("units.{$code}", [$code, false]);

            Unit::queryForBusiness($business)->firstOrCreate(
                ['code' => $code],
                ['business_id' => $business->id, 'name' => $name, 'allows_decimal' => $allowsDecimal],
            );
        }

        foreach ($type->defaultCategories as $name) {
            Category::queryForBusiness($business)->firstOrCreate(['name' => $name], ['business_id' => $business->id]);
        }
    }
}
