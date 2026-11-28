<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/** A person's membership of a shop. */
class BusinessUser extends Pivot
{
    protected $table = 'business_user';

    public $incrementing = true;

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'removed_at' => 'datetime'];
    }
}
