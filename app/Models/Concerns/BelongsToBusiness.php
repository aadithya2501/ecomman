<?php

namespace App\Models\Concerns;

use App\Models\Business;
use App\Models\Scopes\BusinessScope;
use App\Support\Tenancy\CurrentBusiness;
use App\Support\Tenancy\NoCurrentBusiness;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Every shop-owned model uses this: rows are scoped to, and stamped with, the current shop. */
trait BelongsToBusiness
{
    public static function bootBelongsToBusiness(): void
    {
        static::addGlobalScope(new BusinessScope);

        static::creating(function ($model) {
            if ($model->business_id === null) {
                $model->business_id = app(CurrentBusiness::class)->id() ?? throw new NoCurrentBusiness;
            }
        });
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
