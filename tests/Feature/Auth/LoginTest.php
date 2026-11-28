<?php

use App\Models\User;

it('shows the login page', fn () => $this->get('/login')->assertOk()->assertSee(__('Sign in')));

it('logs in and lands on the dashboard', function () {
    [$u] = actingInBusiness('owner');
    auth()->logout();

    $this->post('/login', ['email' => $u->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($u);
});

it('rejects a wrong password', function () {
    $this->post('/login', ['email' => User::factory()->create()->email, 'password' => 'nope'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('throttles after 5 failed attempts, even with the right password', function () {
    $email = User::factory()->create()->email;
    foreach (range(1, 5) as $_) {
        $this->post('/login', ['email' => $email, 'password' => 'nope']);
    }

    $this->post('/login', ['email' => $email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('logs out', function () {
    actingInBusiness();

    $this->post('/logout')->assertRedirect(route('login'));
    $this->assertGuest();
});

it('sends guests to login', fn () => $this->get('/')->assertRedirect(route('login')));
