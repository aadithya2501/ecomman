<?php

use App\Models\Category;
use App\Models\Item;
use App\Support\Tenancy\CurrentBusiness;

// A real request starts with no shop set: the shop comes from the session in
// middleware, and must be set before route-model binding looks up the record.

it('resolves a shop record in the URL when the shop comes only from the session', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create();
    $category = Category::create(['name' => 'Pipes']);
    app(CurrentBusiness::class)->forget();

    $this->get("/items/{$item->id}")->assertOk();
    app(CurrentBusiness::class)->forget();
    $this->put("/categories/{$category->id}", ['name' => 'Pipes & tubes'])->assertRedirect(route('categories.index'));
});
