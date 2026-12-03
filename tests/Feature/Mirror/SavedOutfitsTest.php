<?php

// Saved outfits on the Mirror page (App\Mirror\OutfitController, SaveOutfitRequest).

use App\Mirror\OutfitController;
use App\Mirror\SaveOutfitRequest;
use App\Models\ClothingItem;
use App\Models\Outfit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** An outfit in the shared Sprint 2 format. */
// Saving and deleting Mirror outfits: validation, ownership checks and the shared Sprint 2 format.

function sharedOutfit(string $name, ClothingItem ...$items): array
{
    return [
        'name' => $name,
        'items' => array_map(fn (ClothingItem $item, int $z) => [
            'clothing_id' => $item->id, 'x' => 15.5, 'y' => 20, 'width' => 35, 'height' => 45, 'z_index' => $z,
        ], $items, array_keys($items)),
    ];
}

function saveOutfit(User $user, array $outfit)
{
    return test()->actingAs($user)->postJson(route('mirror.outfits.store'), $outfit);
}

// ---- store ------------------------------------------------------------------

test('guests cannot save outfits', function () {
    $this->postJson(route('mirror.outfits.store'), [])->assertUnauthorized();
});

test('store saves the outfit and its placements in the database', function () {
    $user = User::factory()->create();
    $shirt = ClothingItem::factory()->for($user)->create();
    $jeans = ClothingItem::factory()->for($user)->create();

    $response = saveOutfit($user, sharedOutfit('  Brunch  ', $shirt, $jeans));

    $outfit = Outfit::sole();
    $response->assertCreated()->assertJson([
        'message' => 'Saved Brunch.',
        'outfit' => OutfitController::present($outfit),
    ]);
    expect($outfit->user_id)->toBe($user->id)->and($outfit->name)->toBe('Brunch');
    $this->assertDatabaseHas('outfit_items', [
        'outfit_id' => $outfit->id, 'clothing_item_id' => $jeans->id,
        'x' => 15.5, 'y' => 20, 'width' => 35, 'height' => 45, 'z_index' => 1,
    ]);
});

test('store gives back the outfit in the shared format', function () {
    $user = User::factory()->create();
    $shirt = ClothingItem::factory()->for($user)->create();

    saveOutfit($user, sharedOutfit('Look', $shirt))->assertJsonPath('outfit.items', [[
        'clothing_id' => $shirt->id, 'x' => 15.5, 'y' => 20, 'width' => 35, 'height' => 45, 'z_index' => 0,
    ]]);
});

test('store refuses someone else\'s piece and saves nothing', function () {
    $user = User::factory()->create();
    $mine = ClothingItem::factory()->for($user)->create();
    $theirs = ClothingItem::factory()->create();

    saveOutfit($user, sharedOutfit('Sneaky', $mine, $theirs))->assertForbidden();

    expect(Outfit::count())->toBe(0);
});

test('store refuses a piece that does not exist', function () {
    $user = User::factory()->create();
    $outfit = sharedOutfit('Ghost', ClothingItem::factory()->for($user)->create());
    $outfit['items'][0]['clothing_id'] = 999999;

    saveOutfit($user, $outfit)->assertForbidden();
});

test('store needs a name', function (mixed $name, string $message) {
    $user = User::factory()->create();
    $outfit = sharedOutfit('x', ClothingItem::factory()->for($user)->create());
    $outfit['name'] = $name;

    saveOutfit($user, $outfit)->assertUnprocessable()->assertJsonValidationErrors(['name' => $message]);
})->with([
    'missing' => ['', 'Give your outfit a name.'],
    'too long' => [str_repeat('a', 101), 'Keep the name to 100 characters or fewer.'],
]);

test('store refuses a name the user already has, ignoring case and accents', function (string $existing, string $wanted) {
    $user = User::factory()->create();
    Outfit::factory()->for($user)->create(['name' => $existing]);

    saveOutfit($user, sharedOutfit($wanted, ClothingItem::factory()->for($user)->create()))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name' => 'You already have an outfit with this name.']);
})->with([
    'same' => ['Brunch', 'Brunch'],
    'other case' => ['Brunch', 'BRUNCH'],
    'accented' => ['Été', 'ÉTÉ'],
    'spaces' => ['Brunch', '  brunch '],
]);

test('store allows a name another user already has', function () {
    Outfit::factory()->create(['name' => 'Brunch']);
    $user = User::factory()->create();

    saveOutfit($user, sharedOutfit('Brunch', ClothingItem::factory()->for($user)->create()))->assertCreated();
});

test('store needs at least one piece and at most the limit', function () {
    $user = User::factory()->create();

    saveOutfit($user, ['name' => 'Empty', 'items' => []])
        ->assertJsonValidationErrors(['items' => 'Add at least one piece to the canvas before saving.']);

    $many = ClothingItem::factory()->for($user)->count(SaveOutfitRequest::MAX_PIECES + 1)->create();
    saveOutfit($user, sharedOutfit('Huge', ...$many->all()))
        ->assertJsonValidationErrors(['items' => 'An outfit can hold up to 30 pieces.']);
});

test('store refuses the same piece twice', function () {
    $user = User::factory()->create();
    $shirt = ClothingItem::factory()->for($user)->create();

    saveOutfit($user, sharedOutfit('Twice', $shirt, $shirt))
        ->assertJsonValidationErrors(['items.1.clothing_id' => 'Each piece can only be placed once in an outfit.']);
});

test('store refuses placement outside the allowed range', function (string $field, mixed $value) {
    $user = User::factory()->create();
    $outfit = sharedOutfit('Odd', ClothingItem::factory()->for($user)->create());
    $outfit['items'][0][$field] = $value;

    saveOutfit($user, $outfit)->assertJsonValidationErrors(["items.0.{$field}"]);
})->with([
    ['x', -51], ['x', 101], ['y', 'top'], ['width', 4], ['height', 101], ['z_index', -1], ['z_index', 31], ['z_index', 1.5],
]);

test('store refuses unexpected fields in a piece', function () {
    $user = User::factory()->create();
    $outfit = sharedOutfit('Extra', ClothingItem::factory()->for($user)->create());
    $outfit['items'][0]['user_id'] = 5;

    saveOutfit($user, $outfit)->assertJsonValidationErrors(['items.0']);
});

// ---- destroy ----------------------------------------------------------------

test('destroy deletes the user\'s own outfit and its placements', function () {
    $user = User::factory()->create();
    saveOutfit($user, sharedOutfit('Gone soon', ClothingItem::factory()->for($user)->create()));
    $outfit = Outfit::sole();

    $this->actingAs($user)->deleteJson(route('mirror.outfits.destroy', $outfit))->assertNoContent();

    expect(Outfit::count())->toBe(0)->and(DB::table('outfit_items')->count())->toBe(0);
});

test('destroy refuses someone else\'s outfit', function () {
    $outfit = Outfit::factory()->create();

    $this->actingAs(User::factory()->create())
        ->deleteJson(route('mirror.outfits.destroy', $outfit))
        ->assertForbidden();

    expect(Outfit::count())->toBe(1);
});

test('guests cannot delete outfits', function () {
    $this->deleteJson(route('mirror.outfits.destroy', Outfit::factory()->create()))->assertUnauthorized();
});

// ---- listing on the page -----------------------------------------------------

test('savedFor lists only the user\'s outfits, newest first', function () {
    $user = User::factory()->create();
    Outfit::factory()->for($user)->create(['name' => 'Old', 'created_at' => now()->subDay()]);
    Outfit::factory()->for($user)->create(['name' => 'New']);
    Outfit::factory()->create(['name' => 'Not mine']);

    expect(array_column(OutfitController::savedFor($user), 'name'))->toBe(['New', 'Old']);
});

test('savedFor drops pieces that were deleted from the closet', function () {
    $user = User::factory()->create();
    $shirt = ClothingItem::factory()->for($user)->create();
    $jeans = ClothingItem::factory()->for($user)->create();
    saveOutfit($user, sharedOutfit('Look', $shirt, $jeans));

    $jeans->delete();

    expect(array_column(OutfitController::savedFor($user)[0]['items'], 'clothing_id'))->toBe([$shirt->id]);
});

test('the Mirror page shows saved outfits and a Save button', function () {
    $user = User::factory()->create();
    ClothingItem::factory()->for($user)->create();
    Outfit::factory()->for($user)->create(['name' => 'Friday']);

    $response = $this->actingAs($user)->get(route('mirror'));

    $response->assertOk()
        ->assertSee('Saved outfits')
        ->assertSee('data-test="save-outfit"', false)
        ->assertSee(str_replace('/', '\/', route('mirror.outfits.store')), false);
    expect(array_column($response->viewData('outfits'), 'name'))->toBe(['Friday']);
});
