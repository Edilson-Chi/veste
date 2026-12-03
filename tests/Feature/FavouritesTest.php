<?php

use App\Models\ClothingItem;
use App\Models\Outfit;
use App\Models\User;

// Favourites: the closet's favourites filter and the profile's favourite outfits view.

test('the closet filter includes only owned favourites and respects search', function () {
    $user = User::factory()->create();
    $top = ClothingItem::factory()->for($user)->create(['name' => 'Favourite jacket']);
    ClothingItem::factory()->for($user)->create(['name' => 'Second jacket']);
    $foreign = ClothingItem::factory()->create(['name' => 'Foreign jacket', 'is_favourite' => true]);
    $this->actingAs($user)->patch(route('clothing.favourite', $foreign), ['is_favourite' => 0])->assertForbidden();
    $this->patch(route('clothing.favourite', $top), ['is_favourite' => 1])->assertSessionHasNoErrors();
    $filter = route('closet', ['search' => 'jacket', 'favourites' => 1]);
    $this->get($filter)->assertOk()->assertSee('Favourite jacket')->assertDontSee('Second jacket')->assertDontSee('Foreign jacket');
    $this->from($filter)->patch(route('clothing.favourite', $top), ['is_favourite' => 0])->assertRedirect($filter);
    $this->get($filter)->assertSee('No matching pieces');
});

test('the favourite outfits view excludes ordinary outfits', function () {
    $user = User::factory()->create();
    Outfit::factory()->for($user)->create(['name' => 'Loved outfit', 'is_favourite' => true]);
    Outfit::factory()->for($user)->create(['name' => 'Other outfit', 'is_favourite' => false]);
    $this->actingAs($user)->get(route('profile.show', ['favourites' => 1]))->assertSee('Loved outfit')->assertDontSee('Other outfit');
});
