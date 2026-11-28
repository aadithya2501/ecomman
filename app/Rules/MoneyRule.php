<?php

namespace App\Rules;

use App\Support\Money;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

final class MoneyRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            Money::parse(is_scalar($value) ? (string) $value : 'invalid');
        } catch (InvalidArgumentException) {
            $fail(__('Enter an amount like 1250 or 1,250.50.'));
        }
    }
}
