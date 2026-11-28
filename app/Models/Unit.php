<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    use BelongsToBusiness, HasFactory;

    protected $fillable = ['name', 'code', 'allows_decimal', 'business_id'];

    protected function casts(): array
    {
        return ['allows_decimal' => 'boolean'];
    }
}
