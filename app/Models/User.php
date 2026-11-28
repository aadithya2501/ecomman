<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /** is_super_admin is deliberately not mass assignable. */
    protected $fillable = [
        'name',
        'email',
        'password',
        'theme',
        'palette',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
        ];
    }

    public function businesses(): BelongsToMany
    {
        return $this->belongsToMany(Business::class)->using(BusinessUser::class)
            ->withPivot('is_active', 'removed_at')->withTimestamps()
            ->wherePivotNull('removed_at');
    }

    /** Shops this user may currently work in. */
    public function activeBusinesses(): BelongsToMany
    {
        return $this->businesses()
            ->wherePivot('is_active', true)
            ->where('businesses.is_active', true);
    }

    public function canAccessBusiness(Business $business): bool
    {
        if ($this->is_super_admin) {
            return true;
        }

        return $this->activeBusinesses()->whereKey($business->id)->exists();
    }

    /** Give this user exactly one role in the given shop. */
    public function assignRoleIn(Business $business, string $role): void
    {
        $previous = getPermissionsTeamId();
        setPermissionsTeamId($business->id);

        try {
            $this->unsetRelation('roles')->syncRoles([$role]);
        } finally {
            setPermissionsTeamId($previous);
            $this->unsetRelation('roles')->unsetRelation('permissions');
        }
    }

    /** The role key this user holds in the given shop, if any. */
    public function roleIn(Business $business): ?string
    {
        $tables = config('permission.table_names');

        return DB::table($tables['model_has_roles'])
            ->join($tables['roles'], $tables['roles'].'.id', '=', $tables['model_has_roles'].'.role_id')
            ->where($tables['model_has_roles'].'.model_type', $this->getMorphClass())
            ->where($tables['model_has_roles'].'.model_id', $this->getKey())
            ->where($tables['model_has_roles'].'.business_id', $business->id)
            ->value($tables['roles'].'.name');
    }
}
