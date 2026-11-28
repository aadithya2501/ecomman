<?php

use App\Models\Business;
use App\Models\User;

// Final review I2: a page rendered for one shop must not act on another shop
// after the user switched shops in a different tab.

it('puts the shop id in shop forms and pages', function () {
    [, $a] = actingInBusiness('owner');

    $this->get('/staff/create')
        ->assertSee('name="_business" value="'.$a->id.'"', false)
        ->assertSee('<meta name="business-id" content="'.$a->id.'">', false);
});

it('rejects a form rendered for another shop', function () {
    [$u, $a] = actingInBusiness('owner');
    $b = Business::factory()->create();
    joinShop($u, $b, 'owner');

    $this->withSession(['business_id' => $b->id])
        ->from('/staff/create')
        ->post('/staff', ['_business' => $a->id, 'name' => 'Anu', 'email' => 'anu@x.in', 'password' => 'secret123', 'role' => 'cashier'])
        ->assertRedirect('/staff/create')
        ->assertSessionHas('error', __('You switched shops in another tab. This page was for a different shop, so nothing was saved. Please reload and try again.'));

    expect(User::whereEmail('anu@x.in')->exists())->toBeFalse();
});

it('rejects an AJAX request for another shop with 409', function () {
    [$u, $a] = actingInBusiness('owner');
    $b = Business::factory()->create();
    joinShop($u, $b, 'owner');

    $this->withSession(['business_id' => $b->id])
        ->postJson('/staff', ['name' => 'Anu', 'email' => 'anu@x.in', 'password' => 'secret123', 'role' => 'cashier'], ['X-Business-Id' => (string) $a->id])
        ->assertStatus(409);
    expect(User::whereEmail('anu@x.in')->exists())->toBeFalse();
});

it('accepts a form for the current shop', function () {
    [, $a] = actingInBusiness('owner');

    $this->post('/staff', ['_business' => $a->id, 'name' => 'Anu', 'email' => 'anu@x.in', 'password' => 'secret123', 'role' => 'cashier'])
        ->assertRedirect(route('staff.index'));
    expect(User::whereEmail('anu@x.in')->exists())->toBeTrue();
});
