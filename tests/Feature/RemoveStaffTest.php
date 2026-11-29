<?php

use App\Models\User;

it('removes a cashier, who is then logged out and listed as removed', function () {   // Review Focus 3
    [, $b] = actingInBusiness('owner');
    $cashier = User::factory()->create(['name' => 'Anu']);
    joinShop($cashier, $b, 'cashier');

    $this->delete("/staff/{$cashier->id}")->assertRedirect(route('staff.index'));

    $this->get('/staff?status=removed')->assertSee('Anu')->assertSee(route('staff.restore', $cashier->id));
    $this->actingAs($cashier)->withSession(['business_id' => $b->id])->get('/')->assertRedirect(route('login'));
});

it('restores a removed person with their role', function () {
    [$owner, $b] = actingInBusiness('owner');
    $cashier = User::factory()->create();
    joinShop($cashier, $b, 'cashier');
    $this->delete("/staff/{$cashier->id}");

    $this->post("/staff/{$cashier->id}/restore")->assertRedirect(route('staff.index'));

    expect($b->users()->whereKey($cashier->id)->exists())->toBeTrue()
        ->and($cashier->roleIn($b))->toBe('cashier');
});

it('will not remove the last active owner', function () {   // Review Focus 3
    [$owner] = actingInBusiness('owner');

    $this->delete("/staff/{$owner->id}")->assertSessionHasErrors(['role' => __('A shop needs at least one active owner.')]);
});

it('does not count a removed owner as an owner', function () {
    [$owner, $b] = actingInBusiness('owner');
    $second = User::factory()->create();
    joinShop($second, $b, 'owner');
    $this->delete("/staff/{$second->id}")->assertSessionHasNoErrors();

    $this->delete("/staff/{$owner->id}")->assertSessionHasErrors('role');
});

it('restores a removed person when they are added again, with the new role', function () {   // Review Focus 3
    [, $b] = actingInBusiness('owner');
    $person = User::factory()->create(['email' => 'anu@x.in']);
    joinShop($person, $b, 'cashier');
    $this->delete("/staff/{$person->id}");

    $this->post('/staff', ['name' => 'Anu', 'email' => 'anu@x.in', 'role' => 'manager'])->assertSessionHasNoErrors();

    expect($person->roleIn($b))->toBe('manager')->and($b->users()->whereKey($person->id)->exists())->toBeTrue();
});

it('hides a shop the user was removed from in the switcher', function () {
    [$u, $a] = actingInBusiness('owner', \App\Models\Business::factory()->create(['name' => 'Shop A']));
    $b = \App\Models\Business::factory()->create(['name' => 'Shop B']);
    joinShop($u, $b, 'cashier');
    $b->users()->updateExistingPivot($u->id, ['removed_at' => now()]);

    $this->get('/')->assertDontSee('Shop B');
});
