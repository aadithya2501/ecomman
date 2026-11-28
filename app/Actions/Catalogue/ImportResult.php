<?php

namespace App\Actions\Catalogue;

final readonly class ImportResult
{
    /**
     * @param  array<int, string>  $errors  row number => message; row 0 = the whole file
     */
    public function __construct(public int $created, public array $errors) {}

    public function failed(): bool
    {
        return $this->errors !== [];
    }
}
