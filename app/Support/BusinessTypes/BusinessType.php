<?php

namespace App\Support\BusinessTypes;

final readonly class BusinessType
{
    /**
     * @param  list<string>  $features
     * @param  list<string>  $defaultUnits
     * @param  list<string>  $defaultCategories
     */
    public function __construct(
        public string $key,
        public string $label,
        public array $features,
        public array $defaultUnits,
        public array $defaultCategories,
    ) {}
}
