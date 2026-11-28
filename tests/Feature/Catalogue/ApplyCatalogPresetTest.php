<?php

use App\Actions\Businesses\CreateBusiness;
use App\Actions\Businesses\OnboardShop;
use App\Actions\Catalogue\ApplyCatalogPreset;
use App\Models\Business;
use App\Models\Category;
use App\Models\Unit;

it('seeds the preset units and categories once', function () {
    $b = app(CreateBusiness::class)->handle('Malabar Pipes', 'plumbing');
    app(ApplyCatalogPreset::class)->handle($b);
    app(ApplyCatalogPreset::class)->handle($b);

    expect(Unit::queryForBusiness($b)->pluck('code')->all())->toEqualCanonicalizing(['pcs', 'm', 'ft', 'box', 'set', 'kg'])
        ->and(Unit::queryForBusiness($b)->where('code', 'm')->value('allows_decimal'))->toBeTrue()
        ->and(Unit::queryForBusiness($b)->where('code', 'm')->value('name'))->toBe('Metre')
        ->and(Category::queryForBusiness($b)->count())->toBe(6);
});

it('runs during onboarding', function () {
    $b = app(OnboardShop::class)->handle(['name' => 'K', 'business_type' => 'stationery'], ['name' => 'O', 'email' => 'o@x.in', 'password' => 'secret123']);

    expect(Unit::queryForBusiness($b)->where('code', 'ream')->exists())->toBeTrue();
});

it('backfills existing shops from the command', function () {
    $b = Business::factory()->create(['business_type' => 'electrical']);

    $this->artisan('kada:apply-catalog-presets')->assertSuccessful();

    expect(Unit::queryForBusiness($b)->where('code', 'coil')->exists())->toBeTrue();
});

it('keeps each shop\'s units separate', function () {
    [$a, $b] = Business::factory()->count(2)->create(['business_type' => 'general']);
    app(ApplyCatalogPreset::class)->handle($a);

    expect(Unit::queryForBusiness($b)->count())->toBe(0);
});
