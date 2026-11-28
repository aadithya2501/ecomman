<?php

namespace App\Models;

use App\Support\BusinessTypes\BusinessType;
use App\Support\BusinessTypes\BusinessTypeRegistry;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Business extends Model
{
    use HasFactory;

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

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->settings['features'] ?? [], true);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->using(BusinessUser::class)->withPivot('is_active')->withTimestamps();
    }

    public function type(): BusinessType
    {
        return app(BusinessTypeRegistry::class)->get($this->business_type);
    }
}
