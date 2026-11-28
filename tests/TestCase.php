<?php

namespace Tests;

use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /**
     * Like a real request, each test request starts with no shop set; the
     * middleware works it out from the session. Without this, a shop set by
     * test setup would hide ordering bugs (route binding before the shop is known).
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app->make(CurrentBusiness::class)->forget();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
