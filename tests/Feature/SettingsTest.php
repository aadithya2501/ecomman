<?php

use App\Models\Business;

it('shows the settings page to the owner', function () {
    [, $b] = actingInBusiness('owner', Business::factory()->create(['name' => 'Malabar Pipes']));

    $this->get('/settings')->assertOk()->assertSee('Malabar Pipes')->assertSee('Kerala');
});

it('updates the shop profile and features', function () {
    [, $b] = actingInBusiness('owner');

    $this->put('/settings', ['name' => 'Malabar Pipes', 'gstin' => '32abcde1234f1z5', 'state_code' => '32', 'accent_color' => '#0F766E',
        'phone' => '9847000000', 'address' => 'MG Road, Kochi', 'features' => ['trade_price']])
        ->assertRedirect(route('settings.edit'))
        ->assertSessionHas('status', __('Settings saved.'));

    $b->refresh();
    expect($b->name)->toBe('Malabar Pipes')
        ->and($b->gstin)->toBe('32ABCDE1234F1Z5')
        ->and($b->accent_color)->toBe('#0f766e')
        ->and($b->address)->toBe('MG Road, Kochi')
        ->and($b->hasFeature('trade_price'))->toBeTrue()
        ->and($b->hasFeature('serial_numbers'))->toBeFalse();
});

it('turns all features off when none are ticked', function () {
    [, $b] = actingInBusiness('owner', Business::factory()->create(['settings' => ['features' => ['warranty']]]));

    $this->put('/settings', ['name' => 'X', 'state_code' => '32', 'accent_color' => '#4f46e5'])->assertSessionHasNoErrors();

    expect($b->fresh()->settings['features'])->toBe([]);
});

it('rejects a GSTIN from a different state', function () {
    actingInBusiness('owner');

    $this->put('/settings', ['name' => 'X', 'gstin' => '29ABCDE1234F1Z5', 'state_code' => '32', 'accent_color' => '#4f46e5'])
        ->assertSessionHasErrors(['gstin' => __("This GSTIN is for state :gst, but the shop's state is :state. Check both.", ['gst' => 'Karnataka', 'state' => 'Kerala'])]);
});

it('accepts a GSTIN when the state matches', function () {
    [, $b] = actingInBusiness('owner');

    $this->put('/settings', ['name' => 'X', 'gstin' => '29ABCDE1234F1Z5', 'state_code' => '29', 'accent_color' => '#4f46e5'])->assertSessionHasNoErrors();
    expect($b->fresh()->state_code)->toBe('29');
});

it('rejects an unknown state code', function () {
    actingInBusiness('owner');

    $this->put('/settings', ['name' => 'X', 'state_code' => '25', 'accent_color' => '#4f46e5'])->assertSessionHasErrors('state_code');
});

it('refuses a bad accent colour even outside the form', function () {
    expect(fn () => Business::factory()->create(['accent_color' => 'red;x:y']))->toThrow(InvalidArgumentException::class);
});

it('rejects a bad accent colour in the form', function () {
    actingInBusiness('owner');

    $this->put('/settings', ['name' => 'X', 'state_code' => '32', 'accent_color' => 'red'])->assertSessionHasErrors('accent_color');
});

it('is for owners only', function () {
    actingInBusiness('manager');

    $this->get('/settings')->assertForbidden();
    $this->put('/settings', ['name' => 'Hijack', 'state_code' => '32', 'accent_color' => '#4f46e5'])->assertForbidden();
});

it('rejects unknown feature keys', function () {
    actingInBusiness('owner');

    $this->put('/settings', ['name' => 'X', 'state_code' => '32', 'accent_color' => '#4f46e5', 'features' => ['free_money']])
        ->assertSessionHasErrors('features.0');
});
