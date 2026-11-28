<?php

use App\Actions\Staff\AddStaffMember;
use App\Actions\Staff\UpdateStaffMember;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('lists the shop staff with roles', function () {
    [$owner, $b] = actingInBusiness('owner');
    $other = User::factory()->create(['name' => 'Not Mine']);
    joinShop($other, Business::factory()->create(), 'owner');

    $this->get('/staff')->assertOk()
        ->assertSee($owner->name)->assertSee(__('Owner'))->assertSee(__('You'))
        ->assertDontSee('Not Mine');
});

it('adds a cashier who can then log in to this shop', function () {
    [, $b] = actingInBusiness('owner');

    $this->post('/staff', ['name' => 'Anu', 'email' => 'anu@example.com', 'password' => 'secret123', 'role' => 'cashier'])
        ->assertRedirect(route('staff.index'));

    $anu = User::whereEmail('anu@example.com')->first();
    expect($anu->roleIn($b))->toBe('cashier');

    auth()->logout();
    $this->post('/login', ['email' => 'anu@example.com', 'password' => 'secret123'])->assertRedirect(route('dashboard'));
    $this->get('/')->assertOk()->assertSee($b->name);
});

it('needs a password for a new person', function () {
    actingInBusiness('owner');

    $this->post('/staff', ['name' => 'Anu', 'email' => 'anu@example.com', 'role' => 'cashier'])
        ->assertSessionHasErrors('password');
});

it('rejects an unknown role', function () {
    actingInBusiness('owner');

    $this->post('/staff', ['name' => 'Anu', 'email' => 'anu@example.com', 'password' => 'secret123', 'role' => 'boss'])
        ->assertSessionHasErrors('role');
});

it('attaches an existing user without changing their password', function () {
    [, $b] = actingInBusiness('owner');
    $existing = User::factory()->create(['name' => 'Joseph', 'password' => 'original1']);

    $this->post('/staff', ['name' => 'Ignored', 'email' => $existing->email, 'password' => 'changed12', 'role' => 'manager'])
        ->assertRedirect(route('staff.index'));

    expect(Hash::check('original1', $existing->fresh()->password))->toBeTrue()
        ->and($existing->fresh()->name)->toBe('Joseph')
        ->and($existing->roleIn($b))->toBe('manager');
});

it('refuses to add someone already on the staff', function () {
    [$owner] = actingInBusiness('owner');

    $this->post('/staff', ['name' => 'X', 'email' => $owner->email, 'role' => 'cashier'])
        ->assertSessionHasErrors(['email' => __('This person is already on your staff.')]);
});

it('blocks cashiers from staff pages', function () {
    actingInBusiness('cashier');

    $this->get('/staff')->assertForbidden();
    $this->post('/staff', ['name' => 'A', 'email' => 'a@x.in', 'password' => 'secret123', 'role' => 'owner'])->assertForbidden();
});

it('404s on staff from another shop', function () {                // Review Focus 1
    actingInBusiness('owner');
    $stranger = User::factory()->create();
    joinShop($stranger, Business::factory()->create(), 'cashier');

    $this->get("/staff/{$stranger->id}/edit")->assertNotFound();
    $this->put("/staff/{$stranger->id}", ['role' => 'cashier', 'is_active' => '1'])->assertNotFound();
    expect($stranger->fresh()->businesses()->first()->pivot->is_active)->toBeTrue();
});

it('changes a staff role and turns them off', function () {
    [, $b] = actingInBusiness('owner');
    $cashier = User::factory()->create();
    joinShop($cashier, $b, 'cashier');

    $this->get("/staff/{$cashier->id}/edit")->assertOk()->assertSee($cashier->email);
    $this->put("/staff/{$cashier->id}", ['role' => 'manager', 'is_active' => '0'])->assertRedirect(route('staff.index'));

    expect($cashier->roleIn($b))->toBe('manager')
        ->and($b->users()->whereKey($cashier->id)->first()->pivot->is_active)->toBeFalse();
});

it('refuses to demote the last owner', function () {               // Review Focus 3
    [$owner, $b] = actingInBusiness('owner');

    $this->put("/staff/{$owner->id}", ['role' => 'manager', 'is_active' => '1'])
        ->assertSessionHasErrors(['role' => __('A shop needs at least one active owner.')]);
    expect($owner->roleIn($b))->toBe('owner');
});

it('refuses to switch off the last owner', function () {           // Review Focus 3
    [$owner, $b] = actingInBusiness('owner');

    $this->put("/staff/{$owner->id}", ['role' => 'owner', 'is_active' => '0'])
        ->assertSessionHasErrors('role');
    expect($b->users()->whereKey($owner->id)->first()->pivot->is_active)->toBeTrue();
});

it('lets an owner step down when another owner remains', function () {
    [$owner, $b] = actingInBusiness('owner');
    joinShop(User::factory()->create(), $b, 'owner');

    $this->put("/staff/{$owner->id}", ['role' => 'manager', 'is_active' => '1'])->assertSessionHasNoErrors();
    expect($owner->roleIn($b))->toBe('manager');
});

it('logs out deactivated staff on their next request', function () {   // Review Focus 4
    [, $b] = actingInBusiness('owner');
    $cashier = app(AddStaffMember::class)->handle($b, ['name' => 'C', 'email' => 'c@x.in', 'password' => 'secret123', 'role' => 'cashier']);
    app(UpdateStaffMember::class)->handle($b, $cashier, 'cashier', false);

    $this->actingAs($cashier)->withSession(['business_id' => $b->id])->get('/')->assertRedirect(route('login'));
    $this->assertGuest();
});
