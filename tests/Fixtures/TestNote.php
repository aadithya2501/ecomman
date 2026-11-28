<?php

namespace Tests\Fixtures;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/** A shop-owned model that exists only in tests, to exercise tenancy. */
class TestNote extends Model
{
    use BelongsToBusiness;

    protected $table = 'test_notes';

    protected $guarded = [];

    public $timestamps = false;
}
