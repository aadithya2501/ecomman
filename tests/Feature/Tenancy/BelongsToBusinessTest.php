<?php

use App\Models\Business;
use App\Support\Tenancy\CurrentBusiness;
use App\Support\Tenancy\NoCurrentBusiness;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\TestNote;

beforeEach(function () {
    Schema::create('test_notes', function (Blueprint $table) {
        $table->id();
        $table->foreignId('business_id');
        $table->string('body');
    });
});

it('fills business_id and scopes queries to the current shop', function () {
    [$a, $b] = Business::factory()->count(2)->create();

    app(CurrentBusiness::class)->set($a);
    TestNote::create(['body' => 'A note']);
    app(CurrentBusiness::class)->set($b);
    TestNote::create(['body' => 'B note']);

    expect(TestNote::pluck('body')->all())->toBe(['B note']);

    app(CurrentBusiness::class)->set($a);
    expect(TestNote::pluck('body')->all())->toBe(['A note'])
        ->and(TestNote::first()->business_id)->toBe($a->id);
});

it('returns nothing without a current shop', function () {
    app(CurrentBusiness::class)->set(Business::factory()->create());
    TestNote::create(['body' => 'x']);
    app(CurrentBusiness::class)->forget();

    expect(TestNote::count())->toBe(0);
});

it('refuses to create without a current shop', fn () => TestNote::create(['body' => 'x']))
    ->throws(NoCurrentBusiness::class);
