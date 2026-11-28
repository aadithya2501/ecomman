<?php

use App\Actions\Businesses\OnboardShop;
use App\Models\Business;
use App\Models\User;
use Database\Seeders\DemoSeeder;

function superAdmin(): User
{
    return User::factory()->create(['is_super_admin' => true]);
}

it('forbids non-admins', function () {
    actingInBusiness('owner');

    $this->get('/platform/businesses')->assertForbidden();
    $this->post('/platform/businesses', [])->assertForbidden();
});

it('lists every shop for a super admin', function () {
    Business::factory()->create(['name' => 'Kochi Stationers']);
    $this->actingAs(superAdmin());

    $this->get('/platform/businesses')->assertOk()->assertSee('Kochi Stationers');
});

it('onboards a shop with its owner and preset', function () {
    $this->actingAs(superAdmin());

    $this->post('/platform/businesses', [
        'shop' => ['name' => 'Thrissur Electronics', 'business_type' => 'electronics', 'accent_color' => '#c026d3'],
        'owner' => ['name' => 'Joseph', 'email' => 'joseph@example.com', 'password' => 'secret123'],
    ])->assertRedirect(route('platform.businesses.index'));

    $b = Business::whereSlug('thrissur-electronics')->first();
    expect($b->hasFeature('serial_numbers'))->toBeTrue()
        ->and($b->accent_color)->toBe('#c026d3')
        ->and(User::whereEmail('joseph@example.com')->first()->roleIn($b))->toBe('owner');
});

it('rejects an accent colour that is not a hex colour', function () {
    $this->actingAs(superAdmin());

    $this->post('/platform/businesses', [
        'shop' => ['name' => 'X', 'business_type' => 'general', 'accent_color' => 'red;background:url(x)'],
        'owner' => ['name' => 'O', 'email' => 'o@x.in', 'password' => 'secret123'],
    ])->assertSessionHasErrors('shop.accent_color');
    expect(Business::count())->toBe(0);
});

it('rejects an unknown business type', function () {
    $this->actingAs(superAdmin());

    $this->post('/platform/businesses', [
        'shop' => ['name' => 'X', 'business_type' => 'bakery'],
        'owner' => ['name' => 'O', 'email' => 'o@x.in', 'password' => 'secret123'],
    ])->assertSessionHasErrors('shop.business_type');
});

it('rolls back the shop when the owner cannot be created', function () {
    expect(fn () => app(OnboardShop::class)->handle(['name' => 'Z', 'business_type' => 'general'], ['email' => null]))
        ->toThrow(Illuminate\Validation\ValidationException::class);
    expect(Business::count())->toBe(0);
});

it('enters a shop and shows the admin banner', function () {
    $this->actingAs(superAdmin());
    $b = app(OnboardShop::class)->handle(['name' => 'Kochi Stationers', 'business_type' => 'stationery'],
        ['name' => 'O', 'email' => 'o@x.in', 'password' => 'secret123']);

    $this->post("/platform/businesses/{$b->id}/enter")->assertRedirect(route('dashboard'));
    $this->get('/')->assertOk()->assertSee(__('Viewing :name as platform admin', ['name' => 'Kochi Stationers']));
});

it('sends a super admin with no shop to the platform list', function () {
    $this->actingAs(superAdmin());

    $this->get('/')->assertRedirect(route('platform.businesses.index'));
});

it('makes a super admin from the command line', function () {
    $this->artisan('kada:make-super-admin', ['email' => 'boss@kada.test', '--name' => 'Boss', '--password' => 'secret123'])
        ->assertSuccessful();

    expect(User::whereEmail('boss@kada.test')->first()->is_super_admin)->toBeTrue();
});

it('seeds three demo shops', function () {
    $this->seed(DemoSeeder::class);

    expect(Business::count())->toBe(3)
        ->and(User::where('is_super_admin', true)->count())->toBe(1)
        ->and(User::whereEmail('cashier@kochi-stationers.test')->first()->roleIn(Business::whereSlug('kochi-stationers')->first()))->toBe('cashier');
});

it('does not seed demo shops or the demo admin outside local and testing', function () {   // Final review M1 (re-graded)
    app()->detectEnvironment(fn () => 'staging');

    $this->seed(DemoSeeder::class);

    expect(Business::count())->toBe(0)->and(User::count())->toBe(0);
});

it('can run the demo seeder twice without duplicating shops', function () {
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(Business::count())->toBe(3)->and(User::count())->toBe(7);
});
