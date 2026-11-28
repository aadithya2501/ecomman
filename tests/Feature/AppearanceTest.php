<?php

it('saves a colour palette', function () {
    [$u] = actingInBusiness();

    $this->patch('/me/theme', ['palette' => 'ocean'])->assertNoContent();

    expect($u->fresh()->palette)->toBe('ocean');
});

it('rejects an unknown palette', function () {
    actingInBusiness();

    $this->patchJson('/me/theme', ['palette' => 'neon'])->assertStatus(422);
});

it('still saves the light/dark mode on its own', function () {
    [$u] = actingInBusiness();

    $this->patch('/me/theme', ['theme' => 'dark'])->assertNoContent();

    expect($u->fresh()->theme)->toBe('dark')->and($u->fresh()->palette)->toBe('classic');
});

it('needs a theme or a palette', function () {
    actingInBusiness();

    $this->patchJson('/me/theme', [])->assertStatus(422);
});

it('paints the chosen palette from the server', function () {   // Review Focus 5
    [$u] = actingInBusiness();
    $u->update(['palette' => 'sand']);

    $this->get('/')->assertSee('data-palette="sand"', false);
});

it('falls back to classic for an unknown stored palette', function () {
    [$u] = actingInBusiness();
    $u->forceFill(['palette' => 'gone'])->save();

    $this->get('/')->assertSee('data-palette="classic"', false);
});

it('offers every palette in the appearance menu', function () {
    actingInBusiness();

    $response = $this->get('/');
    foreach (['Classic', 'Slate', 'Sand', 'Ocean', 'High contrast'] as $label) {
        $response->assertSee(__($label));
    }
});
