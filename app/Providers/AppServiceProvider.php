<?php

namespace App\Providers;

use App\Support\BusinessTypes\BusinessTypeRegistry;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BusinessTypeRegistry::class,
            fn ($app) => new BusinessTypeRegistry($app['config']->get('business_types', [])));
    }

    public function boot(): void
    {
        //
    }
}
