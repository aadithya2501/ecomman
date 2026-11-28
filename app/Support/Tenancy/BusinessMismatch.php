<?php

namespace App\Support\Tenancy;

use LogicException;

/** A write tried to put a shop-owned row into a shop other than the current one. */
final class BusinessMismatch extends LogicException
{
    public function __construct(string $message = 'This row belongs to a different shop.')
    {
        parent::__construct($message);
    }
}
