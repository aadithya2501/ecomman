<?php

use App\Models\Item;
use Illuminate\Support\Facades\DB;

function setStock(Item $item, int $milli): void
{
    DB::table('items')->where('id', $item->id)->update(['stock_qty_milli' => $milli]);
}

it('lists items at or below their reorder level, worst first', function () {
    actingInBusiness('store_staff');
    $low = Item::factory()->create(['name' => 'Low one', 'reorder_level_milli' => 5000]);
    setStock($low, 5000);
    $worse = Item::factory()->create(['name' => 'Way below', 'reorder_level_milli' => 10000]);
    setStock($worse, -2000);
    Item::factory()->create(['name' => 'No level set']);
    $fine = Item::factory()->create(['name' => 'Plenty', 'reorder_level_milli' => 1000]);
    setStock($fine, 9000);

    $this->get('/stock/low')->assertOk()
        ->assertSeeInOrder(['Way below', 'Low one'])
        ->assertDontSee('No level set')->assertDontSee('Plenty');
});

it('counts low stock on the dashboard', function () {
    actingInBusiness('owner');
    Item::factory()->count(2)->create(['reorder_level_milli' => 1000]);   // stock 0 ≤ 1

    $this->get('/')->assertSee(route('stock.low'))->assertSeeInOrder([__('Low stock'), '2']);
});

it('skips inactive items', function () {
    actingInBusiness('owner');
    Item::factory()->create(['name' => 'Discontinued', 'reorder_level_milli' => 1000, 'is_active' => false]);

    $this->get('/stock/low')->assertOk()->assertDontSee('Discontinued');
});

it('shows a stock in button only to people who can receive stock', function () {
    actingInBusiness('manager');
    $item = Item::factory()->create(['reorder_level_milli' => 1000]);
    $this->get('/stock/low')->assertSee(route('stock.in.create', $item));
});

it('keeps the low stock page from people without stock.view', function () {
    // every built-in role has stock.view, so use a user with no role in the shop
    [$u, $b] = actingInBusiness('cashier');
    $u->assignRoleIn($b, 'cashier');
    $role = \Spatie\Permission\Models\Role::where('business_id', $b->id)->where('name', 'cashier')->first();
    $role->revokePermissionTo('stock.view');
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    $this->get('/stock/low')->assertForbidden();
    $this->get('/')->assertDontSee(route('stock.low'));
});
