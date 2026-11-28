<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit');

/**
 * Log in as a user holding $role in a shop, with that shop current.
 *
 * @return array{0: \App\Models\User, 1: \App\Models\Business}
 */
function actingInBusiness(string $role = 'owner', ?\App\Models\Business $business = null): array
{
    $business ??= \App\Models\Business::factory()->create();
    app(\App\Actions\Businesses\SetupDefaultRoles::class)->handle($business);

    $user = \App\Models\User::factory()->create();
    $user->businesses()->attach($business, ['is_active' => true]);
    $user->assignRoleIn($business, $role);

    test()->actingAs($user)->withSession(['business_id' => $business->id]);
    app(\App\Support\Tenancy\CurrentBusiness::class)->set($business);

    return [$user, $business];
}

/** Add an existing user to another shop with a role. */
function joinShop(\App\Models\User $user, \App\Models\Business $business, string $role, bool $active = true): void
{
    app(\App\Actions\Businesses\SetupDefaultRoles::class)->handle($business);
    $user->businesses()->attach($business, ['is_active' => $active]);
    $user->assignRoleIn($business, $role);
}
