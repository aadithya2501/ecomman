<?php

use App\Models\Business;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function draw(array $extra = []): string
{
    return http_build_query(['draw' => 1, 'start' => 0, 'length' => 50, 'search' => ['value' => '']] + $extra);
}

it('lists this shop\'s staff with roles, hiding removed people unless asked', function () {
    [$owner, $b] = actingInBusiness('owner');
    $gone = User::factory()->create(['name' => 'Removed Person']);
    joinShop($gone, $b, 'cashier');
    $b->allMembers()->updateExistingPivot($gone->id, ['removed_at' => now()]);
    $stranger = User::factory()->create(['name' => 'Other Shop Person']);
    joinShop($stranger, Business::factory()->create(), 'owner');

    $json = $this->getJson('/staff?'.draw())->assertOk()->json();
    expect($json['recordsTotal'])->toBe(1)
        ->and(json_encode($json))->toContain($owner->name)->toContain(__('Owner'))->not->toContain('Removed Person')->not->toContain('Other Shop Person');

    expect(json_encode($this->getJson('/staff?'.draw(['status' => 'removed']))->json()))->toContain('Removed Person');
});

it('adds staff over AJAX and refuses to remove the last owner with a message', function () {
    [$owner] = actingInBusiness('owner');

    $this->get('/staff/create', ['X-Modal' => '1'])->assertSee('data-modal-content', false);
    $this->postJson('/staff', ['name' => 'Anu', 'email' => 'anu@x.in', 'password' => 'secret123', 'role' => 'cashier'])->assertOk()->assertJsonStructure(['message']);
    $this->deleteJson("/staff/{$owner->id}")->assertStatus(422)->assertJsonPath('message', __('A shop needs at least one active owner.'));
});

it('serves low stock worst first when no order is asked for', function () {
    actingInBusiness('store_staff');
    $a = Item::factory()->create(['name' => 'Slightly low', 'reorder_level_milli' => 5000]);
    $b = Item::factory()->create(['name' => 'Way below', 'reorder_level_milli' => 10000]);
    DB::table('items')->where('id', $a->id)->update(['stock_qty_milli' => 4000]);
    DB::table('items')->where('id', $b->id)->update(['stock_qty_milli' => -2000]);

    $json = $this->getJson('/stock/low?'.draw())->assertOk()->json();

    expect($json['data'][0]['item'])->toContain('Way below')->and($json['data'][1]['item'])->toContain('Slightly low');
});

it('serves the platform shop list to admins only, with a deleted view', function () {
    $gone = Business::factory()->create(['name' => 'Closed Shop']);
    $gone->delete();
    Business::factory()->create(['name' => 'Open Shop']);

    actingInBusiness('owner');
    $this->getJson('/platform/businesses?'.draw())->assertForbidden();

    $this->actingAs(User::factory()->create(['is_super_admin' => true]));
    $live = json_encode($this->getJson('/platform/businesses?'.draw())->assertOk()->json());
    expect($live)->toContain('Open Shop')->not->toContain('Closed Shop');
    expect(json_encode($this->getJson('/platform/businesses?'.draw(['status' => 'deleted']))->json()))->toContain('Closed Shop');
});

it('edits a shop from a pop-up as platform admin', function () {
    $b = Business::factory()->create();
    $this->actingAs(User::factory()->create(['is_super_admin' => true]));

    $this->get("/platform/businesses/{$b->id}/edit", ['X-Modal' => '1'])->assertSee('data-modal-content', false);
    $this->putJson("/platform/businesses/{$b->id}", ['name' => 'Renamed', 'state_code' => '32', 'accent_color' => '#0f766e'])->assertOk()->assertJsonStructure(['message']);
});

it('tells the browser to keep the low stock page in worst-first order', function () {
    actingInBusiness('store_staff');

    $this->get('/stock/low')->assertSee("data-order='[]'", false);
});
