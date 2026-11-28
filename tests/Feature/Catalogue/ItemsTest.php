<?php

use App\Models\Business;
use App\Models\Category;
use App\Models\Item;
use App\Models\Unit;

function pcs(): Unit
{
    return Unit::firstOrCreate(['code' => 'pcs'], ['name' => 'Pieces']);
}

it('creates an item with prices as an owner', function () {
    actingInBusiness('owner');
    $cat = Category::create(['name' => 'Fittings']);

    $this->post('/items', ['name' => 'PVC Elbow 1"', 'unit_id' => pcs()->id, 'category_id' => $cat->id, 'gst_rate_bp' => 1800,
        'hsn_code' => '3917', 'sale_price' => '1,250.50', 'mrp' => '1400', 'cost_price' => '900', 'reorder_level' => '10'])
        ->assertRedirect();

    $item = Item::first();
    expect($item->sale_price_paise)->toBe(125050)
        ->and($item->mrp_paise)->toBe(140000)
        ->and($item->cost_price_paise)->toBe(90000)
        ->and($item->reorder_level_milli)->toBe(10000)
        ->and($item->sku)->toBe('ITM-00001')
        ->and($item->category_id)->toBe($cat->id);
});

it('numbers automatic SKUs in sequence', function () {
    actingInBusiness('owner');
    foreach (['A', 'B'] as $name) {
        $this->post('/items', ['name' => $name, 'unit_id' => pcs()->id, 'gst_rate_bp' => 1800]);
    }

    expect(Item::orderBy('id')->pluck('sku')->all())->toBe(['ITM-00001', 'ITM-00002']);
});

it('saves a manager\'s new item without prices and flags it', function () {             // Review Focus 4
    actingInBusiness('manager');

    $this->post('/items', ['name' => 'Tap', 'unit_id' => pcs()->id, 'gst_rate_bp' => 1800, 'sale_price' => '1']);

    expect(Item::first()->sale_price_paise)->toBeNull()->and(Item::first()->needsPrice())->toBeTrue();
    $this->get('/items')->assertSee(__('Price needed'));
});

it('ignores price changes from a manager', function () {                                 // Review Focus 4
    actingInBusiness('manager');
    $item = Item::factory()->create(['sale_price_paise' => 5000]);

    $this->put("/items/{$item->id}", ['name' => $item->name, 'unit_id' => $item->unit_id, 'gst_rate_bp' => 1800, 'sale_price' => '1'])
        ->assertRedirect();

    expect($item->fresh()->sale_price_paise)->toBe(5000);
});

it('never shows cost to a cashier', function () {                                         // Review Focus 4
    actingInBusiness('cashier');
    $item = Item::factory()->create(['cost_price_paise' => 77777, 'sale_price_paise' => 99900]);

    $this->get('/items')->assertOk()->assertDontSee('777.77')->assertSee('999.00');
    $this->get("/items/{$item->id}")->assertOk()->assertDontSee('777.77')->assertDontSee(__('Cost price'));
});

it('shows cost to a manager', function () {
    actingInBusiness('manager');
    $item = Item::factory()->create(['cost_price_paise' => 77777]);

    $this->get("/items/{$item->id}")->assertSee('777.77');
});

it('rejects a duplicate barcode in the same shop but allows it in another', function () { // Review Focus 3
    $other = Business::factory()->create();
    Item::factory()->forBusiness($other)->create(['barcode' => '8901234567890']);
    actingInBusiness('owner');

    $mine = Item::factory()->create(['barcode' => '8901234567890']);   // same barcode, different shop: fine
    $this->post('/items', ['name' => 'Dup', 'unit_id' => $mine->unit_id, 'gst_rate_bp' => 1800, 'barcode' => '8901234567890'])
        ->assertSessionHasErrors('barcode');
});

it('rejects a duplicate SKU in the same shop', function () {
    actingInBusiness('owner');
    $mine = Item::factory()->create(['sku' => 'PEN-1']);

    $this->post('/items', ['name' => 'Dup', 'unit_id' => $mine->unit_id, 'gst_rate_bp' => 1800, 'sku' => 'PEN-1'])
        ->assertSessionHasErrors('sku');
});

it('rejects a GST rate outside the configured slabs', function () {
    actingInBusiness('owner');

    $this->post('/items', ['name' => 'X', 'unit_id' => pcs()->id, 'gst_rate_bp' => 1200])->assertSessionHasErrors('gst_rate_bp');
});

it('rejects a bad price and a bad HSN code', function () {                               // Review Focus 1
    actingInBusiness('owner');

    $this->post('/items', ['name' => 'X', 'unit_id' => pcs()->id, 'gst_rate_bp' => 1800, 'sale_price' => '12.345', 'hsn_code' => '12345'])
        ->assertSessionHasErrors(['sale_price', 'hsn_code']);
});

it('rejects a fractional reorder level for a whole-number unit', function () {          // Review Focus 2
    actingInBusiness('owner');

    $this->post('/items', ['name' => 'X', 'unit_id' => pcs()->id, 'gst_rate_bp' => 1800, 'reorder_level' => '2.5'])
        ->assertSessionHasErrors('reorder_level');
});

it('stores an alternate unit and its conversion', function () {
    actingInBusiness('owner');
    $box = Unit::create(['name' => 'Box', 'code' => 'box']);

    $this->post('/items', ['name' => 'Elbow', 'unit_id' => pcs()->id, 'gst_rate_bp' => 1800, 'alt_unit_id' => $box->id, 'alt_unit_factor' => '10'])
        ->assertSessionHasNoErrors();

    expect(Item::first()->alt_unit_factor_milli)->toBe(10000);
});

it('rejects a unit from another shop', function () {
    $other = Business::factory()->create();
    $foreignUnit = Unit::queryForBusiness($other)->create(['business_id' => $other->id, 'name' => 'P', 'code' => 'pcs']);
    actingInBusiness('owner');

    $this->post('/items', ['name' => 'X', 'unit_id' => $foreignUnit->id, 'gst_rate_bp' => 1800])->assertSessionHasErrors('unit_id');
});

it('finds items by name, SKU or barcode, treating % literally', function () {
    actingInBusiness('cashier');
    Item::factory()->create(['name' => 'Gel pen blue', 'sku' => 'PEN-1']);
    Item::factory()->create(['name' => '50% off sticker', 'sku' => 'STK-1']);

    $this->get('/items?q=pen-1')->assertSee('Gel pen blue')->assertDontSee('50% off sticker');
    $this->get('/items?q=%25')->assertSee('50% off sticker')->assertDontSee('Gel pen blue');
});

it('blocks cashiers from adding items', function () {
    actingInBusiness('cashier');

    $this->get('/items/create')->assertForbidden();
    $this->post('/items', ['name' => 'X', 'unit_id' => pcs()->id, 'gst_rate_bp' => 1800])->assertForbidden();
});

it('404s on another shop\'s item', function () {
    $other = Business::factory()->create();
    $foreign = Item::factory()->forBusiness($other)->create();
    actingInBusiness('owner');

    $this->get("/items/{$foreign->id}")->assertNotFound();
    $this->get("/items/{$foreign->id}/edit")->assertNotFound();
});

it('refuses to delete a unit that items use', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create();

    $this->delete("/units/{$item->unit_id}")->assertSessionHas('error');
    expect(Unit::whereKey($item->unit_id)->exists())->toBeTrue();
});
