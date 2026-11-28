<?php

namespace Database\Seeders;

use App\Actions\Businesses\OnboardShop;
use App\Actions\Staff\AddStaffMember;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo shops for local development and sales demos on a laptop. Creates a
 * platform admin with a known password, so it runs only in local and testing.
 */
class DemoSeeder extends Seeder
{
    private const SHOPS = [
        ['name' => 'Kochi Stationers', 'business_type' => 'stationery', 'accent_color' => '#2563eb', 'owner' => 'Anil Kumar', 'cashier' => 'Anu Joseph'],
        ['name' => 'Malabar Pipes & Fittings', 'business_type' => 'plumbing', 'accent_color' => '#0f766e', 'owner' => 'Rahul Menon', 'cashier' => 'Fathima Rasheed'],
        ['name' => 'Thrissur Electronics', 'business_type' => 'electronics', 'accent_color' => '#c026d3', 'owner' => 'Joseph Thomas', 'cashier' => 'Vishnu Nair'],
    ];

    public function run(OnboardShop $onboard, AddStaffMember $addStaff): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemoSeeder skipped: it only runs in local and testing environments.');

            return;
        }

        $admin = User::firstOrCreate(['email' => 'admin@kada.test'], ['name' => 'Platform Admin', 'password' => 'password']);
        $admin->forceFill(['is_super_admin' => true])->save();

        foreach (self::SHOPS as $shop) {
            if (\App\Models\Business::withTrashed()->where('slug', \Illuminate\Support\Str::slug($shop['name']))->exists()) {
                continue;   // already seeded: running setup again must not duplicate demo shops
            }

            $business = $onboard->handle(array_intersect_key($shop, array_flip(['name', 'business_type', 'accent_color'])), [
                'name' => $shop['owner'],
                'email' => 'owner@'.\Illuminate\Support\Str::slug($shop['name']).'.test',
                'password' => 'password',
            ]);

            $addStaff->handle($business, [
                'name' => $shop['cashier'],
                'email' => "cashier@{$business->slug}.test",
                'password' => 'password',
                'role' => 'cashier',
            ]);
        }
    }
}
