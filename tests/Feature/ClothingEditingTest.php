<?php

use App\Models\ClothingItem;
use App\Models\User;

// Editing a piece's details from the closet: owners only, validation, and the editor dialog.

test('owners can update clothing details with a success toast', function () {
    $item = ClothingItem::factory()->create();

    $this->actingAs($item->user)->patchJson(route('clothing.update', $item), [
        'name' => 'Linen shirt', 'colour' => 'Navy', 'category' => 'tops',
        'user_id' => User::factory()->create()->id, 'image_path' => 'replacement.jpg',
    ])->assertOk()->assertJson(['redirect' => route('closet')])
        ->assertSessionHas('toast', ['type' => 'success', 'message' => 'Updated Linen shirt in your closet.']);

    $this->assertDatabaseHas('clothing_items', [
        'id' => $item->id, 'name' => 'Linen shirt', 'colour' => 'Navy', 'category' => 'tops',
        'user_id' => $item->user_id, 'image_path' => $item->image_path,
    ]);
});

test('another user cannot edit a piece', function () {
    $item = ClothingItem::factory()->create();

    $this->actingAs(User::factory()->create())->patchJson(route('clothing.update', $item), [
        'name' => 'Changed', 'colour' => 'Navy', 'category' => 'tops',
    ])->assertForbidden();

    expect($item->fresh()->name)->toBe($item->name);
});

test('guests cannot edit a piece', function () {
    $item = ClothingItem::factory()->create();

    $this->patchJson(route('clothing.update', $item), [])->assertUnauthorized();
});

test('invalid details are rejected without changing the piece', function (array $details, string $field) {
    $item = ClothingItem::factory()->create()->refresh();

    $this->actingAs($item->user)->patchJson(route('clothing.update', $item), [
        'name' => 'Shirt', 'colour' => 'Navy', 'category' => 'tops', ...$details,
    ])->assertUnprocessable()->assertJsonValidationErrors($field);

    expect($item->fresh()->getAttributes())->toBe($item->getAttributes());
})->with([
    [['name' => ''], 'name'],
    [['name' => str_repeat('a', 121)], 'name'],
    [['colour' => ''], 'colour'],
    [['colour' => str_repeat('a', 41)], 'colour'],
    [['category' => 'invalid'], 'category'],
]);

test('the closet renders prefilled editors with photo category save and delete controls', function () {
    $item = ClothingItem::factory()->create(['name' => 'Linen shirt', 'colour' => 'Navy', 'category' => 'tops']);

    $this->actingAs($item->user)->get(route('closet'))->assertOk()
        ->assertSee('aria-label="Edit Linen shirt"', false)
        ->assertSee('<dialog', false)
        ->assertSee(route('clothing.update', $item), false)
        ->assertSee('value="Linen shirt"', false)
        ->assertSee('value="Navy"', false)
        ->assertSee('value="tops" selected', false)
        ->assertSee('aria-label="Save changes"', false)
        ->assertSee(route('clothing.destroy', $item), false);
});
