<?php

use App\Models\Unit;

// Browser-side validation reads these attributes; the behaviour itself is
// checked in a real browser. The server keeps every check regardless.

it('ships the validation messages in English from lang/en.json', function () {
    actingInBusiness('owner');

    $this->get('/')->assertSee('<script type="application/json" id="validation-messages">', false)
        ->assertSee(__('Please fill this in.'), false);
});

it('ships the messages on the login page too', fn () => $this->get('/login')
    ->assertSee('id="validation-messages"', false));

it('marks price, quantity, HSN and SKU fields on the item form', function () {
    actingInBusiness('owner');
    Unit::create(['name' => 'Metre', 'code' => 'm', 'allows_decimal' => true]);

    $html = $this->get('/items/create')->assertOk()->getContent();

    expect($html)->toContain('name="sale_price"')
        ->toMatch('/name="sale_price"[^>]*data-rule-money="true"/')
        ->toMatch('/name="reorder_level"[^>]*data-rule-quantity="true"[^>]*data-decimals-from="#unit_id"/')
        ->toMatch('/name="opening_stock"[^>]*data-rule-quantity="true"/')
        ->toMatch('/name="hsn_code"[^>]*data-rule-hsn="true"/')
        ->toMatch('/name="sku"[^>]*data-rule-sku="true"/')
        ->toMatch('/<option value="\d+"[^>]*data-decimals="1"[^>]*>Metre \(m\)/')
        ->toMatch('/name="name"[^>]*required/');
});

it('marks the stock quantity with the unit it is counted in', function () {
    actingInBusiness('owner');
    $item = \App\Models\Item::factory()->create();

    expect($this->get("/items/{$item->id}/stock-in")->getContent())
        ->toMatch('/name="quantity"[^>]*data-rule-quantity="true"[^>]*data-rule-positive="true"[^>]*data-decimals="0"/');
});

it('marks GSTIN, state and colour on the settings form', function () {
    actingInBusiness('owner');

    expect($this->get('/settings')->getContent())
        ->toMatch('/name="gstin"[^>]*data-rule-gstin="true"[^>]*data-gstin-state="#state_code"/')
        ->toMatch('/name="accent_color"[^>]*data-rule-hexcolor="true"/');
});

it('marks staff email and password', function () {
    actingInBusiness('owner');

    expect($this->get('/staff/create')->getContent())
        ->toMatch('/name="email"[^>]*type="email"[^>]*required/')
        ->toMatch('/name="password"[^>]*minlength="8"/');
});

it('marks unit codes', function () {
    actingInBusiness('owner');

    expect($this->get('/units/create')->getContent())->toMatch('/name="code"[^>]*data-rule-unitcode="true"/');
});
