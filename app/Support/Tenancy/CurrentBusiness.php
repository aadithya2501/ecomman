<?php

namespace App\Support\Tenancy;

use App\Models\Business;

/** The shop the current request is working in. Bound per request (scoped). */
final class CurrentBusiness
{
    private ?Business $business = null;

    public function set(Business $business): void
    {
        $this->business = $business;
    }

    public function get(): ?Business
    {
        return $this->business;
    }

    public function id(): ?int
    {
        return $this->business?->id;
    }

    public function require(): Business
    {
        return $this->business ?? throw new NoCurrentBusiness;
    }

    public function forget(): void
    {
        $this->business = null;
    }
}
