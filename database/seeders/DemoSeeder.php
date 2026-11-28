<?php

namespace Database\Seeders;

use App\Actions\Businesses\OnboardShop;
use App\Actions\Staff\AddStaffMember;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo data for sales demos and local development. Never runs in production. */
class DemoSeeder extends Seeder
{
    private const SHOPS = [
        ['name' => 'Kochi Stationers', 'business_type' => 'stationery', 'accent_color' => '#2563eb'],
        ['name' => 'Malabar Pipes & Fittings', 'business_type' => 'plumbing', 'accent_color' => '#0f766e'],
        ['name' => 'Thrissur Electronics', 'business_type' => 'electronics', 'accent_color' => '#c026d3'],
    ];

    public function run(OnboardShop $onboard, AddStaffMember $addStaff): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoSeeder skipped: it never runs in production.');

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
