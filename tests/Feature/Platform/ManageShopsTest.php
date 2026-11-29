<?php

use App\Models\Business;
use App\Models\User;

function admin(): User
{
    return User::factory()->create(['is_super_admin' => true]);
}

it('edits a shop\'s details', function () {
    $b = Business::factory()->create(['name' => 'Old name']);
    $this->actingAs(admin());

    $this->get("/platform/businesses/{$b->id}/edit")->assertOk()->assertSee('Old name');
    $this->put("/platform/businesses/{$b->id}", ['name' => 'New name', 'state_code' => '32', 'accent_color' => '#0f766e', 'features' => ['warranty']])
        ->assertRedirect(route('platform.businesses.index'));

    expect($b->fresh()->name)->toBe('New name')->and($b->fresh()->accent_color)->toBe('#0f766e')->and($b->fresh()->hasFeature('warranty'))->toBeTrue();
});

it('deletes a shop: its staff are logged out and it can be restored', function () {   // Review Focus 2
    [$owner, $b] = actingInBusiness('owner');
    $this->actingAs(admin());

    $this->delete("/platform/businesses/{$b->id}")->assertRedirect(route('platform.businesses.index'));
    $this->get('/platform/businesses?status=deleted')->assertSee($b->name)->assertSee(route('platform.businesses.restore', $b->id));

    $this->actingAs($owner)->withSession(['business_id' => $b->id])->get('/')->assertRedirect(route('login'));

    $this->actingAs(admin())->post("/platform/businesses/{$b->id}/restore")->assertRedirect(route('platform.businesses.index'));
    $this->actingAs($owner)->withSession(['business_id' => $b->id])->get('/')->assertOk();
});

it('keeps shop management for platform admins only', function () {
    [, $b] = actingInBusiness('owner');

    $this->get("/platform/businesses/{$b->id}/edit")->assertForbidden();
    $this->delete("/platform/businesses/{$b->id}")->assertForbidden();
    expect(Business::find($b->id))->not->toBeNull();
});
