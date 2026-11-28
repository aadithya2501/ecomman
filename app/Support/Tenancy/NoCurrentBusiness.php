<?php

namespace App\Support\Tenancy;

use RuntimeException;

final class NoCurrentBusiness extends RuntimeException
{
    public function __construct(string $message = 'No current business is set.')
    {
        parent::__construct($message);
    }
}
