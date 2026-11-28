<?php

namespace App\Support\Tenancy;

use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Reads who holds which role in a shop, in one query. */
final class ShopRoles
{
    /** @return Collection<int, string> user id => role key */
    public static function forBusiness(Business $business): Collection
    {
        $t = config('permission.table_names');

        return DB::table($t['model_has_roles'])
            ->join($t['roles'], $t['roles'].'.id', '=', $t['model_has_roles'].'.role_id')
            ->where($t['model_has_roles'].'.business_id', $business->id)
            ->where($t['model_has_roles'].'.model_type', (new User)->getMorphClass())
            ->pluck($t['roles'].'.name', $t['model_has_roles'].'.model_id')
            ->mapWithKeys(fn ($role, $userId) => [(int) $userId => $role]);
    }

    /** @return list<int> ids of active users holding the owner role */
    public static function activeOwnerIds(Business $business): array
    {
        $owners = self::forBusiness($business)->filter(fn ($role) => $role === 'owner')->keys();

        return $business->users()
            ->wherePivot('is_active', true)
            ->whereKey($owners)
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
