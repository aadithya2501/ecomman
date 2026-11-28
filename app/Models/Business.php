<?php

namespace App\Models;

use App\Support\BusinessTypes\BusinessType;
use App\Support\BusinessTypes\BusinessTypeRegistry;
use InvalidArgumentException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Business extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'business_type', 'gstin', 'state_code', 'phone',
        'address', 'accent_color', 'settings', 'is_active',
    ];

    protected $attributes = [
        'state_code' => '32',
        'accent_color' => '#4f46e5',
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The brand colour is printed into style attributes, so only "#rrggbb" is
     * ever stored, whichever code path writes it.
     */
    protected function accentColor(): Attribute
    {
        return Attribute::make(set: function (string $value) {
            if (! preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
                throw new InvalidArgumentException('Brand colour must look like #4f46e5.');
            }

            return strtolower($value);
        });
    }

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->settings['features'] ?? [], true);
    }

    /** Current staff (on or off). People removed from the shop are excluded. */
    public function users(): BelongsToMany
    {
        return $this->allMembers()->wherePivotNull('removed_at');
    }

    /** People removed from the shop, who can be restored. */
    public function removedUsers(): BelongsToMany
    {
        return $this->allMembers()->wherePivotNotNull('removed_at');
    }

    /** Every membership row, removed or not. For adding, removing and restoring people. */
    public function allMembers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->using(BusinessUser::class)
            ->withPivot('is_active', 'removed_at')->withTimestamps();
    }

    public function type(): BusinessType
    {
        return app(BusinessTypeRegistry::class)->get($this->business_type);
    }
}
