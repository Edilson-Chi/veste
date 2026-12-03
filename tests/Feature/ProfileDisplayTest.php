<?php

use App\Enums\ClothingCategory;
use App\Models\ClothingItem;
use App\Models\Outfit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

// The profile page: access, wardrobe statistics, and showing only the user's own pieces.

uses(RefreshDatabase::class);

test('guests cannot view the profile', function () {
    $this->get(route('profile.show'))
        ->assertRedirect(route('login'));
});

test('authenticated users can view their profile', function () {
    $user = User::factory()->create([
        'name' => 'Alex Morgan',
        'username' => 'alexm',
        'bio' => 'My personal wardrobe.',
    ]);

    $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertOk()
        ->assertSee('Alex Morgan')
        ->assertSee('@alexm')
        ->assertSee('My personal wardrobe.');
});

test('empty wardrobes display zero statistics', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertOk()
        ->assertViewHas('piecesCount', 0)
        ->assertViewHas('looksCount', 0)
        ->assertSee('Your wardrobe is waiting.');
});

test('profile displays correct wardrobe statistics', function () {
    $user = User::factory()->create();

    ClothingItem::factory()->create([
        'user_id' => $user->id,
        'name' => 'White Shirt',
        'category' => ClothingCategory::Tops,
        'colour' => 'White',
    ]);

    ClothingItem::factory()->create([
        'user_id' => $user->id,
        'name' => 'Black Jeans',
        'category' => ClothingCategory::Bottoms,
        'colour' => 'Black',
    ]);

    ClothingItem::factory()->create([
        'user_id' => $user->id,
        'name' => 'White Sneakers',
        'category' => ClothingCategory::Shoes,
        'colour' => 'White',
    ]);

    Outfit::factory()->create([
        'user_id' => $user->id,
        'name' => 'Everyday Outfit',
    ]);

    $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertOk()
        ->assertViewHas('piecesCount', 3)
        ->assertViewHas('looksCount', 1)
        ->assertViewHas('topColour', 'white')
        ->assertSee('White Shirt')
        ->assertSee('Black Jeans')
        ->assertSee('White Sneakers');
});

test('profile does not display another users clothing', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    ClothingItem::factory()->create([
        'user_id' => $user->id,
        'name' => 'My Blue Jacket',
    ]);

    ClothingItem::factory()->create([
        'user_id' => $otherUser->id,
        'name' => 'Private Red Dress',
    ]);

    Outfit::factory()->create([
        'user_id' => $otherUser->id,
    ]);

    $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertOk()
        ->assertViewHas('piecesCount', 1)
        ->assertViewHas('looksCount', 0)
        ->assertSee('My Blue Jacket')
        ->assertDontSee('Private Red Dress');
});

test('favourites belong to the signed in wardrobe', function () {
    $owner = User::factory()->create();
    $outfit = Outfit::factory()->for($owner)->create();
    $this->actingAs(User::factory()->create())->patch(route('profile.favourite', $outfit), ['is_favourite' => 1])->assertForbidden();
    foreach ([1, 0] as $selected) {
        $this->actingAs($owner)->patch(route('profile.favourite', $outfit), ['is_favourite' => $selected])->assertRedirect(route('profile.show'));
        expect($outfit->refresh()->is_favourite)->toBe((bool) $selected);
        $this->get(route('profile.show'))->assertSee($outfit->name)->assertSee($selected ? 'Remove from favourites' : 'Add to favourites');
    }
});
