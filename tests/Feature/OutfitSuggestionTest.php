
<?php

use App\Models\ClothingItem;
use App\Models\User;
use App\Services\OutfitSuggestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function createSuggestionItem(
    User $user,
    string $name,
    string $category,
    string $colour
): ClothingItem {
    return ClothingItem::factory()->create([
        'user_id' => $user->id,
        'name' => $name,
        'category' => $category,
        'colour' => $colour,
    ]);
}

test('generates compatible outfit combinations', function () {
    $user = User::factory()->create();

    createSuggestionItem($user, 'White Shirt', 'tops', 'white');
    createSuggestionItem($user, 'Black Jeans', 'bottoms', 'black');
    createSuggestionItem($user, 'White Shoes', 'shoes', 'white');

    $suggestions = app(OutfitSuggestionService::class)
        ->suggest($user->id);

    expect($suggestions)->toHaveCount(2);

    expect($suggestions[0]['items'])->toHaveCount(3);
    expect($suggestions[0]['score'])->toBe(7);
});

test('returns no suggestions for an empty closet', function () {
    $user = User::factory()->create();

    $suggestions = app(OutfitSuggestionService::class)
        ->suggest($user->id);

    expect($suggestions)->toBe([]);
});

test('does not suggest another users clothing', function () {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();

    createSuggestionItem($firstUser, 'White Shirt', 'tops', 'white');
    createSuggestionItem($secondUser, 'Black Jeans', 'bottoms', 'black');

    $suggestions = app(OutfitSuggestionService::class)
        ->suggest($firstUser->id);

    expect($suggestions)->toBe([]);
});

test('respects the suggestion limit', function () {
    $user = User::factory()->create();

    createSuggestionItem($user, 'White Shirt', 'tops', 'white');
    createSuggestionItem($user, 'Black Shirt', 'tops', 'black');
    createSuggestionItem($user, 'Blue Jeans', 'bottoms', 'blue');

    $suggestions = app(OutfitSuggestionService::class)
        ->suggest($user->id, 1);

    expect($suggestions)->toHaveCount(1);
});

test('does not generate duplicate combinations', function () {
    $user = User::factory()->create();

    createSuggestionItem($user, 'White Shirt', 'tops', 'white');
    createSuggestionItem($user, 'Black Jeans', 'bottoms', 'black');
    createSuggestionItem($user, 'Sneakers', 'shoes', 'white');

    $suggestions = app(OutfitSuggestionService::class)
        ->suggest($user->id);

    $keys = array_map(function ($suggestion) {
        $ids = array_column($suggestion['items'], 'id');
        sort($ids);

        return implode('-', $ids);
    }, $suggestions);

    expect(count($keys))->toBe(count(array_unique($keys)));
});

test('returns clothing image URLs and handles missing images', function () {
    $user = User::factory()->create();

    $shirt = createSuggestionItem(
        $user,
        'White Shirt',
        'tops',
        'white'
    );

    $shirt->update([
        'image_path' => 'clothing/white-tshirt.png',
    ]);

    $jeans = createSuggestionItem(
        $user,
        'Black Jeans',
        'bottoms',
        'black'
    );

    $jeans->update([
        'image_path' => null,
    ]);

    $suggestions = app(OutfitSuggestionService::class)
        ->suggest($user->id);

    expect($suggestions)->not->toBeEmpty();

    $items = collect($suggestions)
        ->flatMap(fn ($suggestion) => $suggestion['items']);

    $shirtItem = $items->firstWhere('id', $shirt->id);
    $jeansItem = $items->firstWhere('id', $jeans->id);

    expect($shirtItem)->not->toBeNull()
        ->and($shirtItem['image_url'])
        ->toBe(
            Storage::disk('public')
                ->url('clothing/white-tshirt.png')
        )
        ->and($jeansItem)->not->toBeNull()
        ->and($jeansItem['image_url'])->toBeNull();
});
