<?php

namespace App\Support\BusinessTypes;

use InvalidArgumentException;

final class BusinessTypeRegistry
{
    /** @var array<string, BusinessType> */
    private array $types = [];

    /** @param  array<string, array{label: string, features: list<string>, units: list<string>, categories: list<string>}>  $config */
    public function __construct(array $config)
    {
        foreach ($config as $key => $type) {
            $this->types[$key] = new BusinessType(
                key: $key,
                label: $type['label'],
                features: $type['features'],
                defaultUnits: $type['units'],
                defaultCategories: $type['categories'],
            );
        }
    }

    /** @return array<string, BusinessType> */
    public function all(): array
    {
        return $this->types;
    }

    public function get(string $key): BusinessType
    {
        return $this->types[$key]
            ?? throw new InvalidArgumentException("Unknown business type [{$key}].");
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->types);
    }
}
