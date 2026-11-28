<?php

use App\Models\Business;
use App\Models\Category;
use App\Models\Unit;

it('lets a manager add a unit', function () {
    actingInBusiness('manager');

    $this->post('/units', ['name' => 'Roll', 'code' => 'Roll', 'allows_decimal' => '0'])->assertRedirect(route('units.index'));

    expect(Unit::where('code', 'roll')->exists())->toBeTrue();
});

it('rejects a duplicate unit code in the same shop', function () {
    actingInBusiness('manager');
    Unit::create(['name' => 'Pieces', 'code' => 'pcs']);

    $this->post('/units', ['name' => 'Pieces again', 'code' => 'pcs'])->assertSessionHasErrors('code');
});

it('allows the same unit code in another shop', function () {
    $other = Business::factory()->create();
    Unit::queryForBusiness($other)->create(['business_id' => $other->id, 'name' => 'Pieces', 'code' => 'pcs']);
    actingInBusiness('manager');

    $this->post('/units', ['name' => 'Pieces', 'code' => 'pcs'])->assertSessionHasNoErrors();
});

it('renames and deletes a category', function () {
    actingInBusiness('owner');
    $cat = Category::create(['name' => 'Pens']);

    $this->put("/categories/{$cat->id}", ['name' => 'Pens & markers'])->assertRedirect(route('categories.index'));
    expect($cat->fresh()->name)->toBe('Pens & markers');

    $this->delete("/categories/{$cat->id}")->assertRedirect(route('categories.index'));
    expect(Category::count())->toBe(0);
});

it('lists units and categories', function () {
    actingInBusiness('owner');
    Unit::create(['name' => 'Metre', 'code' => 'm', 'allows_decimal' => true]);
    Category::create(['name' => 'Pipes']);

    $this->get('/units')->assertOk()->assertSee('Metre');
    $this->get('/categories')->assertOk()->assertSee('Pipes');
});

it('blocks cashiers', function () {
    actingInBusiness('cashier');

    $this->get('/units')->assertForbidden();
    $this->get('/categories')->assertForbidden();
});

it('404s on another shop\'s category', function () {
    $other = Business::factory()->create();
    $foreign = Category::queryForBusiness($other)->create(['name' => 'Theirs', 'business_id' => $other->id]);
    actingInBusiness('owner');

    $this->put("/categories/{$foreign->id}", ['name' => 'Mine now'])->assertNotFound();
    expect(Category::queryForBusiness($other)->find($foreign->id)->name)->toBe('Theirs');
});
