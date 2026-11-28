<?php

use App\Enums\StockMovementType;
use App\Models\Item;
use App\Models\Unit;
use App\Support\Stock\StockLedger;
use Illuminate\Http\UploadedFile;

// Final review I1: the base unit is what every stock figure is counted in.

it('refuses to change an item\'s base unit once stock has been recorded', function () {
    actingInBusiness('owner');
    $metre = Unit::create(['name' => 'Metre', 'code' => 'm', 'allows_decimal' => true]);
    $item = Item::factory()->create(['unit_id' => $metre->id]);
    app(StockLedger::class)->record($item, 2500, StockMovementType::StockIn);
    $pcs = Unit::firstOrCreate(['code' => 'pcs'], ['name' => 'Pieces']);

    $this->put("/items/{$item->id}", ['name' => $item->name, 'unit_id' => $pcs->id, 'gst_rate_bp' => 1800])
        ->assertSessionHasErrors('unit_id');

    expect($item->fresh()->unit_id)->toBe($metre->id);
});

it('still lets an item without stock history change its unit', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create();
    $box = Unit::create(['name' => 'Box', 'code' => 'box']);

    $this->put("/items/{$item->id}", ['name' => $item->name, 'unit_id' => $box->id, 'gst_rate_bp' => 1800])->assertSessionHasNoErrors();
});

it('refuses to turn off decimals on a unit that items use', function () {
    actingInBusiness('owner');
    $metre = Unit::create(['name' => 'Metre', 'code' => 'm', 'allows_decimal' => true]);
    Item::factory()->create(['unit_id' => $metre->id]);

    $this->put("/units/{$metre->id}", ['name' => 'Metre', 'code' => 'm'])->assertSessionHasErrors('allows_decimal');

    expect($metre->fresh()->allows_decimal)->toBeTrue();
});

// Final review I2 and I3: spreadsheet files as people really make them.

function reviewCsv(string $contents): UploadedFile
{
    return UploadedFile::fake()->createWithContent('items.csv', $contents);
}

it('rejects a row with more cells than the header instead of dropping them', function () {
    actingInBusiness('owner');
    Unit::create(['name' => 'Pieces', 'code' => 'pcs']);

    $this->post('/items/import', ['file' => reviewCsv("name,unit,gst_rate,sale_price\nElbow,pcs,18,1,250.50\n")])
        ->assertSessionHasErrors('file');

    expect(Item::count())->toBe(0);
});

it('rejects a header that repeats a column', function () {
    actingInBusiness('owner');
    Unit::create(['name' => 'Pieces', 'code' => 'pcs']);

    $this->post('/items/import', ['file' => reviewCsv("name,unit,gst_rate,name\nA,pcs,18,B\n")])
        ->assertSessionHasErrors('file');
    expect(Item::count())->toBe(0);
});

it('ignores empty trailing columns that Excel adds', function () {
    actingInBusiness('owner');
    Unit::create(['name' => 'Pieces', 'code' => 'pcs']);

    $this->post('/items/import', ['file' => reviewCsv("name,unit,gst_rate,,\r\nElbow,pcs,18,,\r\n")])
        ->assertRedirect(route('items.index'));

    expect(Item::first()->name)->toBe('Elbow');
});

it('reads a file saved in Excel\'s Windows encoding', function () {
    actingInBusiness('owner');
    Unit::create(['name' => 'Pieces', 'code' => 'pcs']);

    $this->post('/items/import', ['file' => reviewCsv("name,unit,gst_rate\n\xBD inch elbow,pcs,18\n")])
        ->assertRedirect(route('items.index'));

    expect(Item::first()->name)->toBe('½ inch elbow');
});
