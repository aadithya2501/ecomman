<?php

use App\Actions\Businesses\CreateBusiness;

it('creates a shop from the plumbing preset', function () {
    $b = app(CreateBusiness::class)->handle('Sree Krishna Hardwares', 'plumbing');

    expect($b->slug)->toBe('sree-krishna-hardwares')
        ->and($b->settings['features'])->toBe(['trade_price'])
        ->and($b->hasFeature('trade_price'))->toBeTrue()
        ->and($b->hasFeature('serial_numbers'))->toBeFalse()
        ->and($b->state_code)->toBe('32')
        ->and($b->accent_color)->toBe('#4f46e5')
        ->and($b->is_active)->toBeTrue();
});

it('makes slugs unique', function () {
    app(CreateBusiness::class)->handle('Sree Krishna Hardwares', 'plumbing');

    expect(app(CreateBusiness::class)->handle('Sree Krishna Hardwares', 'general')->slug)
        ->toBe('sree-krishna-hardwares-2');
});

it('rejects an unknown type', fn () => app(CreateBusiness::class)->handle('X', 'bakery'))
    ->throws(InvalidArgumentException::class);

it('accepts optional attributes', fn () =>
    expect(app(CreateBusiness::class)->handle('Y', 'general', ['gstin' => '32ABCDE1234F1Z5'])->gstin)
        ->toBe('32ABCDE1234F1Z5'));
