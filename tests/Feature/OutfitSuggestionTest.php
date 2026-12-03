
<?php

use App\Models\ClothingItem;
use App\Models\User;
use App\Services\OutfitSuggestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

// Outfit suggestions: colour-compatible combinations, limits, no duplicates, privacy and weather matching.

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
        ->toBe(route('clothing.image', $shirt))
        ->and($jeansItem)->not->toBeNull()
        ->and($jeansItem['image_url'])->toBeNull();
});

test('suggestions rank outerwear for cool weather and skip the forecast when disabled', function () {
    $user = User::factory()->create(['location_label' => 'Kamloops', 'latitude' => 50.67, 'longitude' => -120.34]);
    createSuggestionItem($user, 'Shirt', 'tops', 'black');
    createSuggestionItem($user, 'Pants', 'bottoms', 'black');
    createSuggestionItem($user, 'Sneakers', 'shoes', 'black');
    createSuggestionItem($user, 'Jacket', 'outerwear', 'green');
    Http::fakeSequence()->push(['daily' => ['time' => [now()->toDateString()], 'temperature_2m_max' => [5], 'weather_code' => [0]]])
        ->push(['daily' => ['time' => [now()->toDateString()], 'temperature_2m_max' => [26], 'weather_code' => [0]]]);
    $this->actingAs($user);
    $cold = $this->getJson(route('suggestions.generate'))->assertOk()->json('suggestions.0.items');
    expect(array_column($cold, 'name'))->toContain('Jacket');
    $user->update(['latitude' => 49]);
    $warm = $this->getJson(route('suggestions.generate'))->assertOk()->json('suggestions.0.items');
    expect(array_column($warm, 'name'))->not->toContain('Jacket');
    $user->settings()->update(['weather_matched_suggestions' => false]);
    $user->unsetRelation('settings');
    $user->update(['latitude' => 48]);
    $this->getJson(route('suggestions.generate'))->assertOk()->assertJsonPath('forecast', null)->assertJsonPath('weather_enabled', false);
    Http::assertSentCount(2);
});

test('suggestions lead to an editable mirror outfit and handle pieces removed since generation', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('suggestions.index'))->assertOk()->assertSee('Build your first combination');
    $top = createSuggestionItem($user, 'Linen Shirt', 'tops', 'white');
    $bottom = createSuggestionItem($user, 'Trousers', 'bottoms', 'black');
    $url = route('mirror', ['suggestion' => "$top->id,$bottom->id"]);
    $this->get(route('suggestions.index'))->assertOk()->assertSee('Linen Shirt')->assertSee($url)->assertSee('Try in Mirror');
    $this->get($url)->assertOk()->assertViewHas('suggestion', [$top->id, $bottom->id]);
    $this->actingAs(User::factory()->create())->get($url)->assertRedirect(route('suggestions.index'));
    $bottom->delete();
    $this->actingAs($user)->get($url)->assertRedirect(route('suggestions.index'));
});
