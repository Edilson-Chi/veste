<?php

use App\Enums\ClothingCategory;
use App\Models\ClothingItem;
use App\Models\User;

function piece(User $user, ClothingCategory $category, string $name): ClothingItem
{
    return ClothingItem::factory()->for($user)->inCategory($category)->create(['name' => $name]);
}

/** @return list<int> the piece ids the user ends up wearing in the Mirror after one tap */
function tapSurpriseMe(mixed $test): array
{
    $ids = [];
    $test->followingRedirects()->get(route('surprise'))
        ->assertViewHas('suggestion', function (array $suggestion) use (&$ids) {
            $ids = $suggestion;
            sort($ids);

            return true;
        });

    return $ids;
}

test('guests are sent to the login page', function () {
    $this->get(route('surprise'))->assertRedirect(route('login'));
});

test('every tap is a fresh surprise, not the same outfit each time', function () {
    $user = User::factory()->create();
    foreach (range(1, 15) as $n) {
        piece($user, ClothingCategory::Tops, "Top $n");
        piece($user, ClothingCategory::Bottoms, "Bottoms $n");
    }
    $this->actingAs($user);

    $outfits = collect(range(1, 25))->map(fn () => implode(',', tapSurpriseMe($this)));

    expect($outfits->unique()->count())->toBeGreaterThan(1);
});

test('the outfit never includes pieces from another users closet', function () {
    $user = User::factory()->create();
    $mine = collect([
        piece($user, ClothingCategory::Tops, 'My tee'),
        piece($user, ClothingCategory::Bottoms, 'My jeans'),
    ])->pluck('id');
    $stranger = User::factory()->create();
    foreach (range(1, 10) as $n) {
        piece($stranger, ClothingCategory::Tops, "Their top $n");
        piece($stranger, ClothingCategory::Bottoms, "Their bottoms $n");
    }
    $this->actingAs($user);

    foreach (range(1, 10) as $ignored) {
        expect(collect(tapSurpriseMe($this))->diff($mine))->toBeEmpty();
    }
});

test('a dress with shoes is a complete outfit on its own', function () {
    $user = User::factory()->create();
    $dress = piece($user, ClothingCategory::Dresses, 'Wrap dress');
    $shoes = piece($user, ClothingCategory::Shoes, 'Block heels');
    $this->actingAs($user);

    expect(tapSurpriseMe($this))->toBe([$dress->id, $shoes->id]);
});

test('a closet too small for an outfit sends the user back with a friendly message', function () {
    $user = User::factory()->create();
    piece($user, ClothingCategory::Tops, 'Lonely tee');

    $this->actingAs($user)->get(route('surprise'))
        ->assertRedirect(route('closet'))
        ->assertSessionHas('toast', fn (array $toast) => $toast['type'] === 'error'
            && str_contains($toast['message'], 'Add'));
});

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

test('the Closet page offers a Surprise me button', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('closet'))
        ->assertOk()
        ->assertSee('Surprise me')
        ->assertSee(route('surprise'), false);
});
