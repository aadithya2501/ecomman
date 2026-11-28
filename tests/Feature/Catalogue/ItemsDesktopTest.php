<?php

use App\Enums\StockMovementType;
use App\Models\Business;
use App\Models\Category;
use App\Models\Item;
use App\Models\StockMovement;
use App\Support\Stock\StockLedger;

function dtQuery(array $extra = []): string
{
    return http_build_query(array_replace_recursive(['draw' => 1, 'start' => 0, 'length' => 50, 'search' => ['value' => ''], 'order' => [['column' => 0, 'dir' => 'asc']]], $extra));
}

it('serves the items table from the current shop only', function () {   // Review Focus 1
    $other = Business::factory()->create();
    Item::factory()->forBusiness($other)->create(['name' => 'Foreign item']);
    actingInBusiness('owner');
    Item::factory()->create(['name' => 'Gel pen']);

    $json = $this->getJson('/items?'.dtQuery())->assertOk()->json();

    expect($json['recordsTotal'])->toBe(1)->and(json_encode($json))->toContain('Gel pen')->not->toContain('Foreign item');
});

it('never sends cost or edit buttons to a cashier', function () {   // Review Focus 2
    actingInBusiness('cashier');
    $item = Item::factory()->create(['cost_price_paise' => 77777, 'sale_price_paise' => 99900]);

    $raw = $this->getJson('/items?'.dtQuery())->getContent();

    expect($raw)->not->toContain('777.77')->toContain('999.00')
        ->not->toContain(str_replace('/', '\/', route('items.edit', $item)))
        ->not->toContain('value=\\"DELETE\\"');   // no delete button (its URL is the same as the view link)
});

it('shows deleted items only to people who manage items', function () {
    actingInBusiness('cashier');
    Item::factory()->create(['name' => 'Gone'])->delete();

    expect($this->getJson('/items?'.dtQuery(['status' => 'deleted']))->json('recordsTotal'))->toBe(0);
});

it('filters by category and searches name, SKU and barcode', function () {
    actingInBusiness('owner');
    $pipes = Category::create(['name' => 'Pipes']);
    Item::factory()->create(['name' => 'PVC pipe', 'category_id' => $pipes->id]);
    Item::factory()->create(['name' => 'Elbow', 'barcode' => '8901234']);

    expect($this->getJson('/items?'.dtQuery(['category_id' => $pipes->id]))->json('recordsFiltered'))->toBe(1)
        ->and($this->getJson('/items?'.dtQuery(['search' => ['value' => '8901']]))->json('data.0.item'))->toContain('Elbow');
});

it('opens add and edit as a panel and saves over AJAX', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create();

    $this->get('/items/create', ['X-Modal' => '1'])->assertOk()->assertSee('data-modal-content', false)->assertSee('name="opening_stock"', false);
    $this->get("/items/{$item->id}/edit", ['X-Modal' => '1'])->assertOk()->assertSee('data-modal-content', false);
    $this->postJson('/items', ['name' => 'Tap', 'unit_id' => $item->unit_id, 'gst_rate_bp' => 1800])->assertOk()->assertJsonStructure(['message']);
    $this->putJson("/items/{$item->id}", ['name' => 'Renamed', 'unit_id' => $item->unit_id, 'gst_rate_bp' => 1800])->assertOk();
    $this->deleteJson("/items/{$item->id}")->assertOk();
    $this->postJson("/items/{$item->id}/restore")->assertOk();

    expect(Item::find($item->id)->name)->toBe('Renamed');
});

it('records stock in from a pop-up over AJAX', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create();

    $this->get("/items/{$item->id}/stock-in", ['X-Modal' => '1'])->assertOk()->assertSee('data-modal-content', false);
    $this->postJson("/items/{$item->id}/stock-in", ['quantity' => '4', 'unit' => 'base'])->assertOk()->assertJsonStructure(['message']);
    $this->postJson("/items/{$item->id}/stock-in", ['quantity' => '2.5', 'unit' => 'base'])->assertStatus(422)->assertJsonValidationErrors('quantity');

    expect($item->fresh()->stock_qty_milli)->toBe(4000);
});

it('serves an item\'s stock history as a table, newest first, for that item only', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create();
    $other = Item::factory()->create();
    app(StockLedger::class)->record($item, 1000, StockMovementType::StockIn, note: 'First');
    app(StockLedger::class)->record($item, 2000, StockMovementType::StockIn, note: 'Second');
    app(StockLedger::class)->record($other, 5000, StockMovementType::StockIn, note: 'Not this item');

    $json = $this->getJson("/items/{$item->id}/movements?".http_build_query(['draw' => 1]))->assertOk()->json();

    expect($json['recordsTotal'])->toBe(2)
        ->and($json['data'][0]['change'])->toContain('Second')
        ->and(json_encode($json))->not->toContain('Not this item');
});

it('answers a failed import over AJAX with every row error', function () {
    actingInBusiness('owner');
    \App\Models\Unit::create(['name' => 'Pieces', 'code' => 'pcs']);
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('i.csv', "name,unit,gst_rate\nA,mtr,18\nB,kg,18\n");

    $this->postJson('/items/import', ['file' => $file])->assertStatus(422)
        ->assertJsonPath('errors.file.0', __('Row :row: :message', ['row' => 2, 'message' => __('unit ":code" is not set up in this shop', ['code' => 'mtr'])]))
        ->assertJsonCount(2, 'errors.file');
});
