<?php

it('saves a theme', function () {
    [$u] = actingInBusiness();

    $this->patch('/me/theme', ['theme' => 'dark'])->assertNoContent();
    expect($u->fresh()->theme)->toBe('dark');
});

it('rejects unknown themes', function () {
    actingInBusiness();

    $this->patchJson('/me/theme', ['theme' => 'blue'])->assertStatus(422);
});

it('requires login to change theme', fn () => $this->patchJson('/me/theme', ['theme' => 'dark'])->assertUnauthorized());

it('renders dark from the server and system with a pre-paint script', function () { // Review Focus 5
    [$u] = actingInBusiness();

    $u->update(['theme' => 'dark']);
    $this->get('/')->assertSee('<html lang="en" class="dark"', false);

    $u->update(['theme' => 'light']);
    $this->get('/')->assertSee('<html lang="en" class=""', false)
        ->assertDontSee('prefers-color-scheme: dark', false);

    $u->update(['theme' => 'system']);
    $this->get('/')->assertSee('<html lang="en" class=""', false)
        ->assertSee('prefers-color-scheme: dark', false);
});
