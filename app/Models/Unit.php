<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    use BelongsToBusiness, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'code', 'allows_decimal', 'business_id'];

    protected function casts(): array
    {
        return ['allows_decimal' => 'boolean'];
    }
}
