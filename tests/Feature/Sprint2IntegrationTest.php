<?php

use App\Enums\ClothingCategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// End-to-end Sprint 2 flow: an upload appears in the closet, search and suggestions, per user.

beforeEach(function () {
    Storage::fake();
});

/**
 * Upload clothing through the actual application,
 * then verify that it appears in the Closet.
 */
test('uploaded clothing appears in the closet and can be searched', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('clothing.store'), [
            'image' => UploadedFile::fake()->image('blue-shirt.jpg'),
            'name' => 'Blue Cotton Shirt',
            'colour' => 'Blue',
            'category' => ClothingCategory::Tops->value,
        ])
        ->assertRedirect(route('closet'))
        ->assertSessionHasNoErrors();

    $item = $user->clothingItems()->sole();

    Storage::assertExists($item->image_path);

    $this->get(route('closet'))
        ->assertOk()
        ->assertSee('Blue Cotton Shirt')
        ->assertSee(route('clothing.image', $item), false);

    $this->get(route('closet', [
        'search' => 'Blue',
        'category' => ClothingCategory::Tops->value,
    ]))
        ->assertOk()
        ->assertSee('Blue Cotton Shirt');
});

/**
 * Verify that clothing uploaded by one user
 * remains private to that user.
 */
test('uploaded clothing is isolated between users', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($owner)
        ->post(route('clothing.store'), [
            'image' => UploadedFile::fake()->image('private-shirt.jpg'),
            'name' => 'Private Blue Shirt',
            'colour' => 'Blue',
            'category' => ClothingCategory::Tops->value,
        ])
        ->assertRedirect(route('closet'));

    $item = $owner->clothingItems()->sole();

    expect($item->user_id)->toBe($owner->id);

    expect($owner->clothingItems()->count())->toBe(1);

    expect($otherUser->clothingItems()->count())->toBe(0);

    // Clear the previous user's session messages
    $this->flushSession();

    // Log in as the second user
    $response = $this->actingAs($otherUser)
        ->get(route('closet'));

    $response->assertOk();

    $response->assertViewHas('items', function ($items) use ($item) {
        return $items->doesntContain('id', $item->id);
    });

    $response->assertDontSee('Private Blue Shirt');

    // Verify the second user cannot access the owner's image
    $this->get(route('clothing.image', $item))
        ->assertForbidden();

    $response = $this->actingAs($otherUser)
        ->get(route('closet'));

    $response->assertOk();

    $response->assertViewHas('items', function ($items) use ($item) {
        return $items->doesntContain('id', $item->id);
    });

    $response->assertDontSee('Private Blue Shirt');

    $this->get(route('clothing.image', $item))
        ->assertForbidden();
});

/**
 * Verify that uploaded clothing is available
 * to the outfit suggestion feature.
 */
test('uploaded clothing is available for outfit suggestions', function () {
    $user = User::factory()->create();

    $pieces = [
        ['White Shirt', 'White', ClothingCategory::Tops],
        ['Black Jeans', 'Black', ClothingCategory::Bottoms],
        ['White Sneakers', 'White', ClothingCategory::Shoes],
    ];

    foreach ($pieces as [$name, $colour, $category]) {
        $this->actingAs($user)
            ->post(route('clothing.store'), [
                'image' => UploadedFile::fake()->image('piece.jpg'),
                'name' => $name,
                'colour' => $colour,
                'category' => $category->value,
            ])
            ->assertRedirect(route('closet'))
            ->assertSessionHasNoErrors();
    }

    expect($user->clothingItems()->count())->toBe(3);

    $response = $this->actingAs($user)
        ->getJson(route('suggestions.generate'))
        ->assertOk()
        ->assertJsonStructure(['suggestions']);

    expect($response->json('suggestions'))
        ->toBeArray()
        ->not->toBeEmpty();
});
