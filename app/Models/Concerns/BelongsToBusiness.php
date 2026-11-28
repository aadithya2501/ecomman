<?php

namespace App\Models\Concerns;

use App\Models\Business;
use App\Models\Scopes\BusinessScope;
use App\Support\Tenancy\BusinessMismatch;
use App\Support\Tenancy\CurrentBusiness;
use App\Support\Tenancy\NoCurrentBusiness;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Every shop-owned model uses this: rows are scoped to, and stamped with, the
 * current shop, and can never be written into or moved to another shop.
 */
trait BelongsToBusiness
{
    public static function bootBelongsToBusiness(): void
    {
        static::addGlobalScope(new BusinessScope);

        static::creating(function ($model) {
            $current = app(CurrentBusiness::class)->id();

            if ($model->business_id === null) {
                $model->business_id = $current ?? throw new NoCurrentBusiness;
            } elseif ($current !== null && (int) $model->business_id !== $current) {
                // An explicit shop is only allowed outside a shop (platform jobs, seeding).
                throw new BusinessMismatch;
            }
        });

        static::updating(function ($model) {
            if ($model->isDirty('business_id')) {
                throw new BusinessMismatch('A row cannot be moved to another shop.');
            }
        });
    }

    /**
     * Query one named shop's rows, ignoring the current shop. For platform
     * code that runs outside a shop (commands, onboarding); never for requests.
     */
    public static function queryForBusiness(Business $business): Builder
    {
        return static::query()->withoutGlobalScope(BusinessScope::class)
            ->where((new static)->qualifyColumn('business_id'), $business->id);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
