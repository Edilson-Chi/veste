<?php

use App\Enums\ClothingCategory;
use App\Models\ClothingItem;
use App\Models\User;

function piece(User $user, ClothingCategory $category, string $name): ClothingItem
{
    return ClothingItem::factory()->for($user)->inCategory($category)->create(['name' => $name]);
}

test('tapping Surprise me lands the user in the Mirror wearing a top and bottoms from their closet', function () {
    $user = User::factory()->create();
    $top = piece($user, ClothingCategory::Tops, 'Oxford shirt');
    $bottom = piece($user, ClothingCategory::Bottoms, 'Slim chinos');

    $this->actingAs($user)
        ->followingRedirects()
        ->get(route('surprise'))
        ->assertOk()
        ->assertViewIs('mirror.show')
        ->assertViewHas('suggestion', function (array $ids) use ($top, $bottom) {
            sort($ids);

            return $ids === [$top->id, $bottom->id];
        });
});
