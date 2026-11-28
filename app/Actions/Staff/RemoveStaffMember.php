<?php

namespace App\Actions\Staff;

use App\Models\Business;
use App\Models\User;
use App\Support\Tenancy\ShopRoles;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Removes someone from a shop (restorable). A shop always keeps one active owner. */
final class RemoveStaffMember
{
    public function handle(Business $business, User $user): void
    {
        DB::transaction(function () use ($business, $user) {
            Business::query()->whereKey($business->id)->lockForUpdate()->first();

            if (array_diff(ShopRoles::activeOwnerIds($business), [$user->id]) === []) {
                throw ValidationException::withMessages(['role' => __('A shop needs at least one active owner.')]);
            }

            $business->allMembers()->updateExistingPivot($user->id, ['removed_at' => now()]);
        });
    }

    public function restore(Business $business, User $user): void
    {
        $business->allMembers()->updateExistingPivot($user->id, ['removed_at' => null]);
    }
}
