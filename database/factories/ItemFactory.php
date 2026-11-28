<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Items are made in the current shop by default, with a whole-number "pcs"
 * unit. forBusiness() makes one in a named shop (call it while no shop is current).
 *
 * @extends Factory<\App\Models\Item>
 */
class ItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(3, true)),
            'sku' => 'T-'.fake()->unique()->numerify('######'),
            'gst_rate_bp' => 1800,
            'unit_id' => fn () => Unit::firstOrCreate(['code' => 'pcs'], ['name' => 'Pieces'])->id,
        ];
    }

    public function forBusiness(Business $business): static
    {
        return $this->state(fn () => [
            'business_id' => $business->id,
            'unit_id' => Unit::queryForBusiness($business)
                ->firstOrCreate(['code' => 'pcs'], ['business_id' => $business->id, 'name' => 'Pieces'])->id,
        ]);
    }
}
