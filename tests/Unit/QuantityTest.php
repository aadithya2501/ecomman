<?php

use App\Support\GstRate;
use App\Support\Quantity;

it('parses quantities', fn () => expect(Quantity::parse('2.5', true))->toBe(2500)
    ->and(Quantity::parse('3', false))->toBe(3000)
    ->and(Quantity::parse('-1.25', true))->toBe(-1250)
    ->and(Quantity::parse(' 0.001 ', true))->toBe(1));

it('rejects decimals for whole-number units', fn () => Quantity::parse('2.5', false))->throws(InvalidArgumentException::class);   // Review Focus 2

it('rejects more than three decimals', fn () => Quantity::parse('1.2345', true))->throws(InvalidArgumentException::class);

it('rejects text', fn (string $in) => Quantity::parse($in, true))->with(['', 'abc', '1,5', '--1'])->throws(InvalidArgumentException::class);

it('formats quantities', fn () => expect(Quantity::format(2500))->toBe('2.5')
    ->and(Quantity::format(3000))->toBe('3')
    ->and(Quantity::format(-1250))->toBe('-1.25')
    ->and(Quantity::format(1))->toBe('0.001')
    ->and(Quantity::format(1234567000))->toBe('12,34,567'));

it('converts alternate units exactly', fn () => expect(Quantity::toBase(3000, 10000))->toBe(30000)
    ->and(Quantity::toBase(500, 2000))->toBe(1000));   // Review Focus 2

it('refuses a conversion that leaves a fraction of a milli-unit', fn () => Quantity::toBase(1, 333))->throws(InvalidArgumentException::class);

it('labels GST rates', fn () => expect(GstRate::label(1800))->toBe('18%')->and(GstRate::label(25))->toBe('0.25%')->and(GstRate::label(0))->toBe('0%'));

it('writes milli-units back as plain input text that parses again', fn () => expect(Quantity::toInput(1234567000))->toBe('1234567')
    ->and(Quantity::toInput(2500))->toBe('2.5')
    ->and(Quantity::toInput(null))->toBe('')
    ->and(Quantity::parse(Quantity::toInput(1234567500), true))->toBe(1234567500));
