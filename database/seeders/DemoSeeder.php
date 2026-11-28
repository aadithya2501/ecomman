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
        ['name' => 'Kochi Stationers', 'business_type' => 'stationery', 'accent_color' => '#2563eb'],
        ['name' => 'Malabar Pipes & Fittings', 'business_type' => 'plumbing', 'accent_color' => '#0f766e'],
        ['name' => 'Thrissur Electronics', 'business_type' => 'electronics', 'accent_color' => '#c026d3'],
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
            $business = $onboard->handle($shop, [
                'name' => 'Owner, '.$shop['name'],
                'email' => 'owner@'.\Illuminate\Support\Str::slug($shop['name']).'.test',
                'password' => 'password',
            ]);

            $addStaff->handle($business, [
                'name' => 'Cashier, '.$shop['name'],
                'email' => "cashier@{$business->slug}.test",
                'password' => 'password',
                'role' => 'cashier',
            ]);
        }
    }
}
