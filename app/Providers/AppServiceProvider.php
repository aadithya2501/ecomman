<?php

namespace App\Providers;

use App\Support\BusinessTypes\BusinessTypeRegistry;
use App\Support\Tenancy\CurrentBusiness;
use App\View\Composers\AppLayoutComposer;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BusinessTypeRegistry::class,
            fn ($app) => new BusinessTypeRegistry($app['config']->get('business_types', [])));

        // One instance per request (or queued job), never shared across them.
        $this->app->scoped(CurrentBusiness::class);
    }

    public function boot(): void
    {
        // Platform admins may do anything, in any shop.
        Gate::before(fn ($user) => $user->is_super_admin ? true : null);

        // Cost prices: people who buy stock or see profit. Never cashiers or store staff.
        Gate::define('view-cost', fn ($user) => $user->can('purchases.manage') || $user->can('reports.profit'));

        View::composer('layouts.app', AppLayoutComposer::class);

        // Stamps a form with the shop it was rendered for (see SetCurrentBusiness).
        Blade::directive('businessField', fn () => '<input type="hidden" name="_business" value="<?php echo e(app(\\App\\Support\\Tenancy\\CurrentBusiness::class)->id()); ?>">');
    }
}
