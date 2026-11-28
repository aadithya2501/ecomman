<?php

use App\Models\Business;
use App\Models\Category;
use App\Models\Item;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\UploadedFile;

it('gives a new automatic SKU after the newest item was deleted', function () {   // C1
    actingInBusiness('owner');
    $pcs = Unit::create(['name' => 'Pieces', 'code' => 'pcs']);
    $this->post('/items', ['name' => 'A', 'unit_id' => $pcs->id, 'gst_rate_bp' => 1800]);
    $this->post('/items', ['name' => 'B', 'unit_id' => $pcs->id, 'gst_rate_bp' => 1800]);
    Item::where('sku', 'ITM-00002')->first()->delete();

    $this->post('/items', ['name' => 'C', 'unit_id' => $pcs->id, 'gst_rate_bp' => 1800])->assertSessionHasNoErrors();

    expect(Item::where('name', 'C')->value('sku'))->toBe('ITM-00003');
});

it('reports a deleted category in an import instead of crashing', function () {   // I2
    actingInBusiness('owner');
    Unit::create(['name' => 'Pieces', 'code' => 'pcs']);
    Category::create(['name' => 'Pipes'])->delete();

    $this->post('/items/import', ['file' => UploadedFile::fake()->createWithContent('i.csv', "name,unit,gst_rate,category\nA,pcs,18,Pipes\n")])
        ->assertSessionHasErrors(['file' => __('Row :row: :message', ['row' => 2, 'message' => __('category ":name" was deleted. Restore it on the Categories page first.', ['name' => 'Pipes'])])]);

    expect(Item::count())->toBe(0);
});

it('shows the active owner, not a removed one, in the platform shop list', function () {   // I3
    $b = Business::factory()->create();
    app(\App\Actions\Businesses\SetupDefaultRoles::class)->handle($b);
    $removed = User::factory()->create(['email' => 'aaa-removed@x.in']);
    $active = User::factory()->create(['email' => 'zzz-active@x.in']);
    joinShop($removed, $b, 'owner');
    joinShop($active, $b, 'owner');
    $b->allMembers()->updateExistingPivot($removed->id, ['removed_at' => now()]);

    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->get('/platform/businesses')->assertSee('zzz-active@x.in')->assertDontSee('aaa-removed@x.in');
});

it('gives each inline unit and category field its own id and field wrapper', function () {   // I4
    actingInBusiness('owner');
    $a = Unit::create(['name' => 'Roll', 'code' => 'roll']);
    $b = Unit::create(['name' => 'Coil', 'code' => 'coil']);
    $cat = Category::create(['name' => 'Pipes']);

    expect($this->get('/units')->getContent())
        ->toContain('id="unit-'.$a->id.'-name"')->toContain('id="unit-'.$b->id.'-code"')
        ->toMatch('/<div data-field[^>]*>\s*<input name="name" value="Roll"/');
    expect($this->get('/categories')->getContent())->toContain('id="category-'.$cat->id.'-name"');
});
