<?php

use App\Models\ClothingItem;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

// Deleting a piece: owners only, photo files removed, and the confirm prompt on cards.

beforeEach(function () {
    Storage::fake();
});

test('owners can delete a piece and its photos with a success toast', function () {
    $item = ClothingItem::factory()->create([
        'name' => 'Linen shirt',
        'source_photo_path' => 'closets/source.jpg',
    ]);
    Storage::put($item->image_path, 'photo');
    Storage::put($item->source_photo_path, 'source');

    $this->actingAs($item->user)->delete(route('clothing.destroy', $item))
        ->assertRedirect(route('closet'))
        ->assertSessionHas('toast', ['type' => 'success', 'message' => 'Deleted Linen shirt from your closet.']);

    $this->assertModelMissing($item);
    Storage::assertMissing([$item->image_path, $item->source_photo_path]);
    $this->get(route('closet'))->assertOk()->assertSee('Your closet is empty')
        ->assertSee('Deleted Linen shirt from your closet.');
});

test('users cannot delete another users piece or its photos', function () {
    $item = ClothingItem::factory()->create();
    Storage::put($item->image_path, 'photo');

    $this->actingAs(User::factory()->create())->delete(route('clothing.destroy', $item))
        ->assertForbidden();

    $this->assertModelExists($item);
    Storage::assertExists($item->image_path);
});

test('guests cannot delete pieces', function () {
    $item = ClothingItem::factory()->create();

    $this->delete(route('clothing.destroy', $item))->assertRedirect(route('login'));

    $this->assertModelExists($item);
});

test('pieces without uploaded photos can be deleted', function () {
    $item = ClothingItem::factory()->create(['image_path' => null]);

    $this->actingAs($item->user)->delete(route('clothing.destroy', $item))
        ->assertRedirect(route('closet'));

    $this->assertModelMissing($item);
});

test('closet cards show an accessible delete button and confirmation', function () {
    $item = ClothingItem::factory()->create(['name' => 'Linen shirt']);

    $this->actingAs($item->user)->get(route('closet'))->assertOk()
        ->assertSee(route('clothing.destroy', $item), false)
        ->assertSee('aria-label="Delete Linen shirt"', false)
        ->assertSee('return window.confirm(', false);
});
