<?php

use App\Models\Unit;

it('returns just the form for a pop-up request', function () {
    actingInBusiness('owner');

    $this->get('/units/create', ['X-Modal' => '1'])->assertOk()
        ->assertSee('data-modal-content', false)
        ->assertSee('name="code"', false)
        ->assertDontSee('aria-label="'.__('Main').'"', false);   // no sidebar
});

it('opens the same form as a full page without JavaScript', function () {
    actingInBusiness('owner');

    $this->get('/units/create')->assertOk()->assertSee('aria-label="'.__('Main').'"', false)->assertSee('name="code"', false);
});

it('saves over AJAX and answers with JSON', function () {
    actingInBusiness('owner');

    $this->postJson('/units', ['name' => 'Roll', 'code' => 'roll'])->assertOk()->assertJson(['message' => __('Unit added.')]);
    expect(Unit::where('code', 'roll')->exists())->toBeTrue();
});

it('answers invalid AJAX saves with 422 field errors', function () {   // Review Focus 4
    actingInBusiness('owner');

    $this->postJson('/units', ['name' => '', 'code' => '9x'])->assertStatus(422)->assertJsonValidationErrors(['name', 'code']);
});

it('edits and deletes over AJAX', function () {
    actingInBusiness('owner');
    $unit = Unit::create(['name' => 'Roll', 'code' => 'roll']);

    $this->get("/units/{$unit->id}/edit", ['X-Modal' => '1'])->assertOk()->assertSee('value="Roll"', false);
    $this->putJson("/units/{$unit->id}", ['name' => 'Rolls', 'code' => 'roll'])->assertOk()->assertJson(['message' => __('Unit saved.')]);
    $this->deleteJson("/units/{$unit->id}")->assertOk()->assertJson(['message' => __('Unit deleted.')]);
    $this->postJson("/units/{$unit->id}/restore")->assertOk()->assertJson(['message' => __('Unit restored.')]);
});

it('still redirects a plain form post', function () {   // Review Focus 5
    actingInBusiness('owner');

    $this->post('/units', ['name' => 'Roll', 'code' => 'roll'])->assertRedirect(route('units.index'));
});

it('answers a refused delete over AJAX with 422 and the reason', function () {
    actingInBusiness('owner');
    $item = \App\Models\Item::factory()->create();

    $this->deleteJson("/units/{$item->unit_id}")->assertStatus(422)->assertJsonFragment(['message' => __('This is used by :count items. Move them first.', ['count' => 1])]);
});
