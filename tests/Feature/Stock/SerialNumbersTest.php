<?php

use App\Models\Business;
use App\Models\Item;
use App\Models\ItemSerial;
use App\Models\Unit;

beforeEach(function () {
    [$this->owner, $this->shop] = actingInBusiness('owner', Business::factory()->create(['settings' => ['features' => ['serial_numbers', 'warranty']]]));
    $this->phone = Item::factory()->create(['track_serials' => true, 'warranty_months' => 12]);
});

it('adds stock with one serial per unit', function () {
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '2', 'unit' => 'base', 'serials' => ['imei-1', ' IMEI-2 ']])->assertRedirect();

    expect($this->phone->fresh()->stock_qty_milli)->toBe(2000)
        ->and(ItemSerial::where('item_id', $this->phone->id)->orderBy('id')->pluck('serial')->all())->toBe(['IMEI-1', 'IMEI-2'])
        ->and(ItemSerial::first()->status)->toBe('in_stock');
});

it('rejects a serial count that does not match the quantity', function () {
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '2', 'unit' => 'base', 'serials' => ['IMEI-1']])->assertSessionHasErrors('serials');

    expect($this->phone->fresh()->stock_qty_milli)->toBe(0)->and(ItemSerial::count())->toBe(0);
});

it('rejects duplicate serials, in the form or already in stock', function () {
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '2', 'unit' => 'base', 'serials' => ['A', 'a']])->assertSessionHasErrors('serials');
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '1', 'unit' => 'base', 'serials' => ['A']])->assertSessionHasNoErrors();
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '1', 'unit' => 'base', 'serials' => ['A']])->assertSessionHasErrors('serials');

    expect($this->phone->fresh()->stock_qty_milli)->toBe(1000);
});

it('rejects blank serials', function () {
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '2', 'unit' => 'base', 'serials' => ['A', '  ']])->assertSessionHasErrors('serials');
});

it('writes off chosen serials on a removal adjustment', function () {
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '2', 'unit' => 'base', 'serials' => ['A', 'B']]);

    $this->post("/items/{$this->phone->id}/adjust", ['quantity' => '1', 'unit' => 'base', 'direction' => 'remove', 'reason' => 'damaged', 'serials' => ['B']])
        ->assertRedirect();

    expect(ItemSerial::where('serial', 'B')->value('status'))->toBe('written_off')
        ->and(ItemSerial::where('serial', 'A')->value('status'))->toBe('in_stock')
        ->and($this->phone->fresh()->stock_qty_milli)->toBe(1000);
});

it('refuses to write off a serial that is not in stock', function () {
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '1', 'unit' => 'base', 'serials' => ['A']]);

    $this->post("/items/{$this->phone->id}/adjust", ['quantity' => '1', 'unit' => 'base', 'direction' => 'remove', 'reason' => 'lost', 'serials' => ['NOPE']])
        ->assertSessionHasErrors('serials');

    expect($this->phone->fresh()->stock_qty_milli)->toBe(1000);
});

it('needs serials for opening stock of a tracked item', function () {
    $unit = Unit::firstOrCreate(['code' => 'pcs'], ['name' => 'Pieces']);

    $this->post('/items', ['name' => 'Phone X', 'unit_id' => $unit->id, 'gst_rate_bp' => 1800, 'track_serials' => '1', 'opening_stock' => '2'])
        ->assertSessionHasErrors('serials');
    expect(Item::where('name', 'Phone X')->exists())->toBeFalse();

    $this->post('/items', ['name' => 'Phone X', 'unit_id' => $unit->id, 'gst_rate_bp' => 1800, 'track_serials' => '1', 'opening_stock' => '2', 'serials' => ['S1', 'S2']])
        ->assertSessionHasNoErrors();
    expect(ItemSerial::count())->toBe(2);
});

it('lists serials and warranty on the item page', function () {
    $this->post("/items/{$this->phone->id}/stock-in", ['quantity' => '1', 'unit' => 'base', 'serials' => ['IMEI-9']]);

    $this->get("/items/{$this->phone->id}")->assertSee('IMEI-9')->assertSee(__('In stock'))->assertSee(trans_choice(':count month|:count months', 12, ['count' => 12]));
});

it('ignores track_serials for shops without the feature', function () {
    actingInBusiness('owner');
    $unit = Unit::create(['name' => 'Pieces', 'code' => 'pcs']);

    $this->post('/items', ['name' => 'Tap', 'unit_id' => $unit->id, 'gst_rate_bp' => 1800, 'track_serials' => '1']);

    expect(Item::where('name', 'Tap')->first()->track_serials)->toBeFalse();
});
