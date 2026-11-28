<?php

use App\Models\Category;
use App\Models\Item;
use App\Models\Unit;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    [$this->owner] = actingInBusiness('owner');
    Unit::create(['name' => 'Pieces', 'code' => 'pcs']);
    Unit::create(['name' => 'Metre', 'code' => 'm', 'allows_decimal' => true]);
});

function csvUpload(string $contents): UploadedFile
{
    return UploadedFile::fake()->createWithContent('items.csv', $contents);
}

it('imports items with prices, categories and opening stock', function () {
    $csv = "name,unit,gst_rate,sale_price,category,opening_stock\nPVC pipe,m,18,\"1,250.50\",Pipes,120.5\nElbow,pcs,18,45,Fittings,10\n";

    $this->post('/items/import', ['file' => csvUpload($csv)])
        ->assertRedirect(route('items.index'))
        ->assertSessionHas('status', __(':count items imported.', ['count' => 2]));

    $pipe = Item::where('name', 'PVC pipe')->first();
    expect($pipe->stock_qty_milli)->toBe(120500)
        ->and($pipe->sale_price_paise)->toBe(125050)
        ->and($pipe->gst_rate_bp)->toBe(1800)
        ->and(Category::pluck('name')->sort()->values()->all())->toBe(['Fittings', 'Pipes']);
});

it('imports nothing when one row is bad, and names the row', function () {                // Review Focus 5
    $rows = collect(range(1, 499))->map(fn ($i) => "Item {$i},pcs,18,10")->implode("\n");
    $csv = "name,unit,gst_rate,sale_price\n{$rows}\nBad one,mtr,18,10\n";

    $this->post('/items/import', ['file' => csvUpload($csv)])
        ->assertSessionHasErrors(['file' => __('Row :row: :message', ['row' => 501, 'message' => __('unit ":code" is not set up in this shop', ['code' => 'mtr'])])]);

    expect(Item::count())->toBe(0)->and(Category::count())->toBe(0);
});

it('reads an Excel-saved file with BOM and CRLF', function () {                             // Review Focus 5
    $csv = "\xEF\xBB\xBFName,Unit,GST_Rate\r\nGel pen blue,pcs,18\r\n";

    $this->post('/items/import', ['file' => csvUpload($csv)])->assertRedirect(route('items.index'));

    expect(Item::first()->name)->toBe('Gel pen blue');
});

it('skips blank lines', function () {
    $this->post('/items/import', ['file' => csvUpload("name,unit,gst_rate\nA,pcs,18\n,,\n\nB,pcs,5\n")])->assertRedirect(route('items.index'));

    expect(Item::count())->toBe(2)->and(Item::where('name', 'B')->value('gst_rate_bp'))->toBe(500);
});

it('rejects duplicate SKUs in the file', function () {
    $csv = "name,unit,gst_rate,sku\nA,pcs,18,X1\nB,pcs,18,X1\n";

    $this->post('/items/import', ['file' => csvUpload($csv)])
        ->assertSessionHasErrors(['file' => __('Row :row: :message', ['row' => 3, 'message' => __('SKU ":sku" appears more than once', ['sku' => 'X1'])])]);

    expect(Item::count())->toBe(0);
});

it('rejects a SKU that already exists', function () {
    Item::factory()->create(['sku' => 'X1']);

    $this->post('/items/import', ['file' => csvUpload("name,unit,gst_rate,sku\nA,pcs,18,X1\n")])
        ->assertSessionHasErrors(['file' => __('Row :row: :message', ['row' => 2, 'message' => __('SKU ":sku" already exists', ['sku' => 'X1'])])]);
});

it('rejects bad prices, GST rates and fractional pieces with the row number', function () {
    $csv = "name,unit,gst_rate,sale_price,opening_stock\nA,pcs,12,10,1\nB,pcs,18,abc,1\nC,pcs,18,10,2.5\n";

    $response = $this->post('/items/import', ['file' => csvUpload($csv)]);

    $errors = session('errors')->get('file');
    expect(collect($errors)->filter(fn ($e) => str_starts_with($e, 'Row 2:'))->isNotEmpty())->toBeTrue()
        ->and(collect($errors)->filter(fn ($e) => str_starts_with($e, 'Row 3:'))->isNotEmpty())->toBeTrue()
        ->and(collect($errors)->filter(fn ($e) => str_starts_with($e, 'Row 4:'))->isNotEmpty())->toBeTrue();
    expect(Item::count())->toBe(0);
});

it('rejects a missing required column', function () {
    $this->post('/items/import', ['file' => csvUpload("name,unit\nA,pcs\n")])
        ->assertSessionHasErrors(['file' => __('the header row must include :columns', ['columns' => 'gst_rate'])]);
});

it('rejects an unknown column so typos are not silently ignored', function () {
    $this->post('/items/import', ['file' => csvUpload("name,unit,gst_rate,sale price\nA,pcs,18,10\n")])
        ->assertSessionHasErrors('file');
    expect(Item::count())->toBe(0);
});

it('rejects more than 5,000 rows', function () {
    $rows = str_repeat("A,pcs,18\n", 5001);

    $this->post('/items/import', ['file' => csvUpload("name,unit,gst_rate\n".$rows)])
        ->assertSessionHasErrors(['file' => __('the file has more than :max rows', ['max' => '5,000'])]);
});

it('is only for people who can set prices', function () {
    actingInBusiness('manager');

    $this->get('/items/import')->assertForbidden();
});

it('serves a template', fn () => $this->get('/items/import/template.csv')->assertOk()
    ->assertHeader('content-type', 'text/csv; charset=UTF-8')
    ->assertSee('name,sku,barcode'));
