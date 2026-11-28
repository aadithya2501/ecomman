<?php

use App\Models\Business;
use App\Models\User;
use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'auth', 'business'])->get('/_t', fn () => (string) app(CurrentBusiness::class)->id());
    if (! Route::has('login')) {
        // Temporary stand-in until the real login route exists (Task 3).
        Route::get('/login', fn () => 'login')->name('login');
    }
    app('router')->getRoutes()->refreshNameLookups();
});

it('falls back to a shop the user belongs to', function () {
    [$mine, $other] = Business::factory()->count(2)->create();
    $u = User::factory()->create();
    $u->businesses()->attach($mine, ['is_active' => true]);

    $this->actingAs($u)->withSession(['business_id' => $other->id])->get('/_t')
        ->assertOk()->assertSeeText((string) $mine->id)
        ->assertSessionHas('business_id', $mine->id);
});

it('keeps the session shop when the user may use it', function () {
    [$a, $b] = Business::factory()->count(2)->create();
    $u = User::factory()->create();
    $u->businesses()->attach([$a->id => ['is_active' => true], $b->id => ['is_active' => true]]);

    $this->actingAs($u)->withSession(['business_id' => $b->id])->get('/_t')
        ->assertOk()->assertSeeText((string) $b->id);
});

it('logs out a user with no active shop', function () {   // Review Focus 4
    $b = Business::factory()->create();
    $u = User::factory()->create();
    $u->businesses()->attach($b, ['is_active' => false]);

    $this->actingAs($u)->withSession(['business_id' => $b->id])->get('/_t')
        ->assertRedirect(route('login'));
    $this->assertGuest();
});

it('ignores a shop that has been switched off', function () {
    $b = Business::factory()->create(['is_active' => false]);
    $u = User::factory()->create();
    $u->businesses()->attach($b, ['is_active' => true]);

    $this->actingAs($u)->withSession(['business_id' => $b->id])->get('/_t')
        ->assertRedirect(route('login'));
});

it('lets a super admin use any shop', function () {
    $b = Business::factory()->create();

    $this->actingAs(User::factory()->create(['is_super_admin' => true]))
        ->withSession(['business_id' => $b->id])->get('/_t')
        ->assertOk()->assertSeeText((string) $b->id);
});
