<?php

namespace App\Actions\Businesses;

use App\Models\Business;
use App\Support\BusinessTypes\BusinessTypeRegistry;
use Illuminate\Support\Str;

final class CreateBusiness
{
    public function __construct(private BusinessTypeRegistry $types) {}

    /** @param  array<string, mixed>  $attributes  optional: gstin, state_code, phone, address, accent_color */
    public function handle(string $name, string $type, array $attributes = []): Business
    {
        $preset = $this->types->get($type);

        return Business::create([
            ...array_intersect_key($attributes, array_flip(['gstin', 'state_code', 'phone', 'address', 'accent_color'])),
            'name' => $name,
            'slug' => $this->uniqueSlug($name),
            'business_type' => $preset->key,
            'settings' => ['features' => $preset->features],
        ])->refresh();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'shop';
        $slug = $base;

        for ($i = 2; Business::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
