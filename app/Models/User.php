<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** is_super_admin is deliberately not mass assignable. */
    protected $fillable = [
        'name',
        'email',
        'password',
        'theme',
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
        return $this->belongsToMany(Business::class)->withPivot('is_active')->withTimestamps();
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
}
