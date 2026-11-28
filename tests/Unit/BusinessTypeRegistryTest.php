<?php

use App\Support\BusinessTypes\BusinessTypeRegistry;

it('lists exactly the five types', fn () =>
    expect(app(BusinessTypeRegistry::class)->keys())
        ->toBe(['stationery', 'plumbing', 'electrical', 'electronics', 'general']));

it('gives electronics serial numbers and warranty', fn () =>
    expect(app(BusinessTypeRegistry::class)->get('electronics')->features)
        ->toBe(['serial_numbers', 'warranty']));

it('rejects an unknown type', fn () => app(BusinessTypeRegistry::class)->get('bakery'))
    ->throws(InvalidArgumentException::class);
