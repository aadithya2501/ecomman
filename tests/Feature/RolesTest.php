<?php

use App\Actions\Businesses\SetupDefaultRoles;
use App\Models\Business;
use App\Support\Tenancy\CurrentBusiness;
use Spatie\Permission\Models\Role;

it('creates the four roles once', function () {
    $b = Business::factory()->create();
    app(SetupDefaultRoles::class)->handle($b);
    app(SetupDefaultRoles::class)->handle($b);

    expect(Role::where('business_id', $b->id)->pluck('name')->sort()->values()->all())
        ->toBe(['cashier', 'manager', 'owner', 'store_staff']);
});

it('limits cashiers', function () {
    [$u] = actingInBusiness('cashier');

    expect($u->can('billing.create'))->toBeTrue()
        ->and($u->can('reports.profit'))->toBeFalse()
        ->and($u->can('prices.edit'))->toBeFalse()
        ->and($u->can('billing.delete'))->toBeFalse();
});

it('gives owners every permission', function () {
    [$u] = actingInBusiness('owner');

    foreach (config('kada_permissions.permissions') as $permission) {
        expect($u->can($permission))->toBeTrue();
    }
});

it('reports the role a user holds in a shop', function () {
    [$u, $b] = actingInBusiness('manager');

    expect($u->roleIn($b))->toBe('manager')
        ->and($u->roleIn(Business::factory()->create()))->toBeNull();
});

it('drops owner rights when switching to a shop where the user is cashier', function () { // Review Focus 2
    [$u, $a] = actingInBusiness('owner');
    $b = Business::factory()->create();
    app(SetupDefaultRoles::class)->handle($b);
    $u->businesses()->attach($b, ['is_active' => true]);
    $u->assignRoleIn($b, 'cashier');

    app(CurrentBusiness::class)->set($b);
    expect($u->can('reports.profit'))->toBeFalse();

    app(CurrentBusiness::class)->set($a);
    expect($u->can('reports.profit'))->toBeTrue();
});
