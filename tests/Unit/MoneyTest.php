<?php

use App\Support\Money;

it('parses rupees the way people type them', function (string $in, int $paise) {
    expect(Money::parse($in))->toBe($paise);
})->with([['1250', 125000], ['1,250.50', 125050], ['₹1250', 125000], [' 99 ', 9900], ['0.5', 50], ['1,00,000', 10000000], ['₹ 12.05', 1205]]);

it('treats blank as no price', fn () => expect(Money::parse('  '))->toBeNull()->and(Money::parse(null))->toBeNull());

it('rejects bad amounts', fn (string $in) => Money::parse($in))
    ->with(['12.345', '-5', 'abc', '1.2.3', '.', '₹'])->throws(InvalidArgumentException::class);

it('formats with Indian grouping', fn () => expect(Money::format(12345650))->toBe('₹1,23,456.50')
    ->and(Money::format(0))->toBe('₹0.00')
    ->and(Money::format(5))->toBe('₹0.05')
    ->and(Money::format(99999))->toBe('₹999.99')
    ->and(Money::format(null))->toBe('—'));

it('writes paise back as plain input text that parses again', fn () => expect(Money::toInput(125050))->toBe('1250.50')
    ->and(Money::toInput(10000000))->toBe('100000.00')
    ->and(Money::toInput(null))->toBe('')
    ->and(Money::parse(Money::toInput(125050)))->toBe(125050));
