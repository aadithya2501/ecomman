<?php

use App\Models\Business;

it('shows owners every menu item', function () {
    actingInBusiness('owner');

    $this->get('/')->assertOk()
        ->assertSee(route('staff.index'))
        ->assertSee(route('settings.edit'));
});

it('hides staff and settings from cashiers', function () {
    actingInBusiness('cashier');

    $this->get('/')->assertOk()
        ->assertDontSee(route('staff.index'))
        ->assertDontSee(route('settings.edit'));
});

it('blocks cashiers from the settings page', function () {
    actingInBusiness('cashier');

    $this->get(route('settings.edit'))->assertForbidden();
});

it('paints the shop accent colour and name', function () {
    actingInBusiness('owner', Business::factory()->create(['name' => 'Malabar Pipes', 'accent_color' => '#0f766e']));

    $this->get('/')->assertSee('--accent: #0f766e', false)->assertSee('Malabar Pipes');
});

it('shows empty-state dashboard cards, not fake numbers', function () {
    actingInBusiness('owner');

    $this->get('/')->assertSee(__("Today's sales"))->assertSee(__('Available after setup'));
});
