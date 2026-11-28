<?php

namespace App\Actions\Businesses;

use App\Models\Business;

/** Saves a shop's profile, colour and features, from shop settings or the platform admin. */
final class UpdateBusinessDetails
{
    /** @param  array<string, mixed>  $data  validated by UpdateSettingsRequest */
    public function handle(Business $business, array $data): void
    {
        $business->update([
            'name' => $data['name'],
            'gstin' => $data['gstin'] ?? null,
            'state_code' => $data['state_code'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'accent_color' => $data['accent_color'],
            'settings' => [...($business->settings ?? []), 'features' => array_values(array_unique($data['features'] ?? []))],
        ]);
    }
}
