<?php

namespace App\Models\Scopes;

use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** Limits queries to the current shop. With no current shop, matches nothing. */
final class BusinessScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $id = app(CurrentBusiness::class)->id();

        $id === null
            ? $builder->whereRaw('1 = 0')
            : $builder->where($model->qualifyColumn('business_id'), $id);
    }
}
