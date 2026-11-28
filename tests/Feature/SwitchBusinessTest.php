<?php

use App\Models\Business;

it('switches to another shop the user belongs to', function () {
    [$u] = actingInBusiness('owner');
    $b = Business::factory()->create(['name' => 'Kochi Stationers']);
    joinShop($u, $b, 'manager');

    $this->post('/business/switch', ['business_id' => $b->id])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('business_id', $b->id)
        ->assertSessionHas('status', __('Switched to :name', ['name' => 'Kochi Stationers']));

    $this->get('/')->assertSee('Kochi Stationers')->assertDontSee(route('staff.index'));
});

it('refuses a shop the user does not belong to', function () {
    [, $a] = actingInBusiness();

    $this->post('/business/switch', ['business_id' => Business::factory()->create()->id])
        ->assertForbidden()->assertSessionHas('business_id', $a->id);
});

it('refuses a shop where the user is deactivated', function () {
    [$u] = actingInBusiness();
    $b = Business::factory()->create();
    joinShop($u, $b, 'cashier', active: false);

    $this->post('/business/switch', ['business_id' => $b->id])->assertForbidden();
});

it('refuses a shop id that does not exist', function () {
    actingInBusiness();

    $this->post('/business/switch', ['business_id' => 999999])->assertForbidden();
});

it('lists the other shops in the switcher only when there are several', function () {
    [$u] = actingInBusiness('owner', Business::factory()->create(['name' => 'Shop One']));
    $this->get('/')->assertDontSee(__('Switch shop'));

    joinShop($u, Business::factory()->create(['name' => 'Shop Two']), 'cashier');
    $this->get('/')->assertSee(__('Switch shop'))->assertSee('Shop Two');
});
