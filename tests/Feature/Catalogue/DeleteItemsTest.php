<?php

use App\Enums\StockMovementType;
use App\Models\Business;
use App\Models\Item;
use App\Models\StockMovement;
use App\Support\Stock\StockLedger;

it('deletes an item, keeping its stock history', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create(['name' => 'Old tap', 'reorder_level_milli' => 5000]);
    app(StockLedger::class)->record($item, 1000, StockMovementType::StockIn);

    $this->delete("/items/{$item->id}")->assertRedirect(route('items.index'));

    $this->get('/items')->assertSee(__(':name was deleted. You can restore it from Deleted items.', ['name' => 'Old tap']))
        ->assertDontSee(route('items.show', $item));
    $this->get('/stock/low')->assertDontSee('Old tap');
    $this->get("/items/{$item->id}")->assertNotFound();
    expect(StockMovement::where('item_id', $item->id)->count())->toBe(1);
});

it('lists deleted items and restores one with its stock intact', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create(['name' => 'Old tap']);
    app(StockLedger::class)->record($item, 3000, StockMovementType::StockIn);
    $item->delete();

    $this->get('/items?status=deleted')->assertOk()->assertSee('Old tap')->assertSee(route('items.restore', $item));
    $this->post("/items/{$item->id}/restore")->assertRedirect(route('items.show', $item));

    expect(Item::find($item->id)?->stock_qty_milli)->toBe(3000);
});

it('does not let a cashier delete or restore', function () {
    actingInBusiness('cashier');
    $item = Item::factory()->create();

    $this->delete("/items/{$item->id}")->assertForbidden();
    $this->post("/items/{$item->id}/restore")->assertForbidden();
    expect(Item::find($item->id))->not->toBeNull();
});

it('keeps a deleted item\'s SKU reserved and says so', function () {   // Review Focus 1
    actingInBusiness('owner');
    $old = Item::factory()->create(['sku' => 'TAP-1']);
    $old->delete();

    $this->post('/items', ['name' => 'New tap', 'unit_id' => $old->unit_id, 'gst_rate_bp' => 1800, 'sku' => 'TAP-1'])
        ->assertSessionHasErrors(['sku' => __('This SKU is already used, possibly by a deleted item. Restore that item or pick another SKU.')]);
});

it('cannot restore another shop\'s deleted item', function () {
    $other = Business::factory()->create();
    $foreign = Item::factory()->forBusiness($other)->create();
    $foreign->delete();
    actingInBusiness('owner');

    $this->post("/items/{$foreign->id}/restore")->assertNotFound();
});
