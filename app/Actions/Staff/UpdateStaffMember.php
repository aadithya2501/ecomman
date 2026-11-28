<?php

namespace App\Actions\Staff;

use App\Models\Business;
use App\Models\User;
use App\Support\Tenancy\ShopRoles;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateStaffMember
{
    /** Changes a staff member's role and on/off status. A shop always keeps one active owner. */
    public function handle(Business $business, User $user, string $role, bool $active): void
    {
        DB::transaction(function () use ($business, $user, $role, $active) {
            // Serialise staff changes per shop: without this row lock, two owners
            // demoting each other at the same moment could both pass the check below.
            Business::query()->whereKey($business->id)->lockForUpdate()->first();

            $remainingOwners = array_diff(ShopRoles::activeOwnerIds($business), [$user->id]);

            if (($role !== 'owner' || ! $active) && $remainingOwners === []) {
                throw ValidationException::withMessages(['role' => __('A shop needs at least one active owner.')]);
            }

            $business->users()->updateExistingPivot($user->id, ['is_active' => $active]);
            $user->assignRoleIn($business, $role);
        });
    }
}
