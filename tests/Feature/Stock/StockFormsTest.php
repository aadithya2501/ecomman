<?php

use App\Enums\StockMovementType;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Support\Stock\StockLedger;

it('records opening stock when an item is created', function () {
    actingInBusiness('owner');
    $unit = Unit::create(['name' => 'Metre', 'code' => 'm', 'allows_decimal' => true]);

    $this->post('/items', ['name' => 'PVC pipe', 'unit_id' => $unit->id, 'gst_rate_bp' => 1800, 'opening_stock' => '120.5'])
        ->assertSessionHasNoErrors();

    expect(Item::first()->stock_qty_milli)->toBe(120500)
        ->and(StockMovement::first()->type)->toBe(StockMovementType::Opening);
});

it('rejects fractional opening stock for pieces and saves nothing', function () {         // Review Focus 2
    actingInBusiness('owner');
    $pcs = Unit::create(['name' => 'Pieces', 'code' => 'pcs']);

    $this->post('/items', ['name' => 'Elbow', 'unit_id' => $pcs->id, 'gst_rate_bp' => 1800, 'opening_stock' => '2.5'])
        ->assertSessionHasErrors('opening_stock');

    expect(Item::count())->toBe(0);
});

it('lets store staff add stock in the alternate unit', function () {                    // Review Focus 2
    actingInBusiness('store_staff');
    $box = Unit::create(['name' => 'Box', 'code' => 'box']);
    $item = Item::factory()->create(['alt_unit_id' => $box->id, 'alt_unit_factor_milli' => 10000]);

    $this->post("/items/{$item->id}/stock-in", ['quantity' => '3', 'unit' => 'alt', 'note' => 'Delivery'])->assertRedirect(route('items.show', $item));

    expect($item->fresh()->stock_qty_milli)->toBe(30000)
        ->and(StockMovement::first()->note)->toBe('Delivery');
});

it('rejects half a piece', function () {                                                 // Review Focus 2
    actingInBusiness('store_staff');
    $item = Item::factory()->create();

    $this->post("/items/{$item->id}/stock-in", ['quantity' => '2.5', 'unit' => 'base'])->assertSessionHasErrors('quantity');

    expect($item->fresh()->stock_qty_milli)->toBe(0);
});

it('rejects zero or negative stock in', function () {
    actingInBusiness('store_staff');
    $item = Item::factory()->create();

    $this->post("/items/{$item->id}/stock-in", ['quantity' => '0', 'unit' => 'base'])->assertSessionHasErrors('quantity');
    $this->post("/items/{$item->id}/stock-in", ['quantity' => '-2', 'unit' => 'base'])->assertSessionHasErrors('quantity');
});

it('keeps cashiers out of stock in', function () {
    actingInBusiness('cashier');
    $item = Item::factory()->create();

    $this->get("/items/{$item->id}/stock-in")->assertForbidden();
});

it('requires a reason and stock.adjust to adjust', function () {
    actingInBusiness('store_staff');
    $item = Item::factory()->create();

    $this->post("/items/{$item->id}/adjust", ['quantity' => '1', 'unit' => 'base', 'direction' => 'remove', 'reason' => 'damaged'])->assertForbidden();

    actingInBusiness('manager', $item->business);
    $this->post("/items/{$item->id}/adjust", ['quantity' => '1', 'unit' => 'base', 'direction' => 'remove'])->assertSessionHasErrors('reason');
    $this->post("/items/{$item->id}/adjust", ['quantity' => '1', 'unit' => 'base', 'direction' => 'remove', 'reason' => 'damaged'])->assertRedirect();

    expect($item->fresh()->stock_qty_milli)->toBe(-1000);
});

it('shows the stock history on the item page', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create();
    app(StockLedger::class)->record($item, 4000, StockMovementType::StockIn, note: 'From Kochi depot');

    $this->get("/items/{$item->id}")->assertSee('From Kochi depot')->assertSee(__('Stock in'));
});

it('shows stock buttons only to people who may use them', function () {
    actingInBusiness('cashier');
    $item = Item::factory()->create();

    $this->get("/items/{$item->id}")->assertDontSee(route('stock.in.create', $item))->assertDontSee(route('stock.adjust.create', $item));
});

it('offers an opening stock field when adding an item, but not when editing', function () {
    actingInBusiness('owner');
    Unit::create(['name' => 'Pieces', 'code' => 'pcs']);
    $item = Item::factory()->create();

    $this->get('/items/create')->assertSee('name="opening_stock"', false);
    $this->get("/items/{$item->id}/edit")->assertDontSee('name="opening_stock"', false);
});
