<?php

use App\Actions\Catalogue\ApplyCatalogPreset;
use App\Models\Business;
use App\Models\Category;
use App\Models\Item;
use App\Models\Unit;

it('deletes and restores a category', function () {
    actingInBusiness('owner');
    $cat = Category::create(['name' => 'Pens']);

    $this->delete("/categories/{$cat->id}")->assertRedirect(route('categories.index'));
    expect(Category::count())->toBe(0)->and(Category::withTrashed()->count())->toBe(1);

    $this->get('/categories?status=deleted')->assertSee('Pens')->assertSee(route('categories.restore', $cat));
    $this->post("/categories/{$cat->id}/restore")->assertRedirect(route('categories.index'));
    expect(Category::count())->toBe(1);
});

it('deletes and restores a unit', function () {
    actingInBusiness('owner');
    $unit = Unit::create(['name' => 'Roll', 'code' => 'roll']);

    $this->delete("/units/{$unit->id}")->assertRedirect(route('units.index'));
    $this->post("/units/{$unit->id}/restore")->assertRedirect(route('units.index'));

    expect(Unit::where('code', 'roll')->exists())->toBeTrue();
});

it('will not delete a unit used only by a deleted item', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create();
    $item->delete();

    $this->delete("/units/{$item->unit_id}")->assertSessionHas('error');
    expect(Unit::find($item->unit_id))->not->toBeNull();
});

it('keeps a deleted unit\'s code reserved and says so', function () {   // Review Focus 1
    actingInBusiness('owner');
    Unit::create(['name' => 'Roll', 'code' => 'roll'])->delete();

    $this->post('/units', ['name' => 'Roll', 'code' => 'roll'])
        ->assertSessionHasErrors(['code' => __('This code is already used, possibly by a deleted unit. Restore it from the Deleted list.')]);
});

it('does not recreate a deleted preset unit', function () {
    $b = Business::factory()->create(['business_type' => 'plumbing']);
    app(ApplyCatalogPreset::class)->handle($b);
    Unit::queryForBusiness($b)->where('code', 'ft')->first()->delete();

    app(ApplyCatalogPreset::class)->handle($b);   // must not hit the unique index

    expect(Unit::queryForBusiness($b)->where('code', 'ft')->exists())->toBeFalse();
});

it('makes a fresh slug when a deleted shop holds the old one', function () {
    $b = app(\App\Actions\Businesses\CreateBusiness::class)->handle('Kochi Stationers', 'stationery');
    $b->delete();

    expect(app(\App\Actions\Businesses\CreateBusiness::class)->handle('Kochi Stationers', 'stationery')->slug)->toBe('kochi-stationers-2');
});
