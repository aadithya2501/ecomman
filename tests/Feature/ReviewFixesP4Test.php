<?php

use App\Models\Business;
use App\Models\Item;

it('renders an empty table without a fake data row, so DataTables shows its own message', function () {   // I1
    actingInBusiness('owner');

    $html = $this->get('/units?status=deleted')->assertOk()->getContent();

    expect($html)->not->toContain('class="dt-empty"')->toContain('<noscript>');
});

it('survives array-shaped search and order parameters', function () {   // I2
    actingInBusiness('owner');
    \App\Models\Unit::create(['name' => 'Metre', 'code' => 'm']);

    $this->getJson('/units?draw=1&search[value][]=x')->assertOk();
    $this->getJson('/units?draw=1&order[0][column]=0&order[0][dir][]=x')->assertOk();
    $this->getJson('/units?draw=1&search=plain-string&order=nonsense')->assertOk();
});

it('refuses a table or pop-up load from a tab opened for another shop', function () {   // I4
    [$u, $a] = actingInBusiness('owner');
    $b = Business::factory()->create();
    joinShop($u, $b, 'owner');

    $this->withSession(['business_id' => $b->id])
        ->getJson('/items?draw=1', ['X-Business-Id' => (string) $a->id])->assertStatus(409);
    $this->withSession(['business_id' => $b->id])
        ->get('/units/create', ['X-Modal' => '1', 'X-Business-Id' => (string) $a->id, 'X-Requested-With' => 'XMLHttpRequest'])->assertStatus(409);
    $this->withSession(['business_id' => $b->id])
        ->getJson('/items?draw=1', ['X-Business-Id' => (string) $b->id])->assertOk();
});
