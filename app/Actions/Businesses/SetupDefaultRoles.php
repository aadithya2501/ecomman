<?php

namespace App\Actions\Businesses;

use App\Models\Business;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Creates the shop's Owner/Manager/Cashier/Store staff roles. Safe to run again. */
final class SetupDefaultRoles
{
    public function handle(Business $business): void
    {
        $all = config('kada_permissions.permissions');

        foreach ($all as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (config('kada_permissions.roles') as $roleName => $permissions) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
                'business_id' => $business->id,
            ]);
            $role->syncPermissions($permissions === '*' ? $all : $permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
