<?php

use App\Enums\ClothingCategory;
use App\Models\ClothingItem;
use App\Models\User;

// Surprise me: random complete outfits from the user's own closet, and the small-closet message.

function piece(User $user, ClothingCategory $category, string $name, string $colour = 'Black'): ClothingItem
{
    return ClothingItem::factory()->for($user)->inCategory($category)->create(['name' => $name, 'colour' => $colour]);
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
        piece($user, ClothingCategory::Shoes, "Shoes $n");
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
        piece($user, ClothingCategory::Shoes, 'My sneakers'),
    ])->pluck('id');
    $stranger = User::factory()->create();
    foreach (range(1, 10) as $n) {
        piece($stranger, ClothingCategory::Tops, "Their top $n");
        piece($stranger, ClothingCategory::Bottoms, "Their bottoms $n");
        piece($stranger, ClothingCategory::Shoes, "Their shoes $n");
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

test('tapping Surprise me lands the user in the Mirror wearing a top, bottoms and shoes from their closet', function () {
    $user = User::factory()->create();
    $top = piece($user, ClothingCategory::Tops, 'Oxford shirt');
    $bottom = piece($user, ClothingCategory::Bottoms, 'Slim chinos');
    $shoes = piece($user, ClothingCategory::Shoes, 'Loafers');

    $this->actingAs($user)
        ->followingRedirects()
        ->get(route('surprise'))
        ->assertOk()
        ->assertViewIs('mirror.show')
        ->assertViewHas('suggestion', function (array $ids) use ($top, $bottom, $shoes) {
            sort($ids);

            return $ids === [$top->id, $bottom->id, $shoes->id];
        });
});

test('the Closet page offers a Surprise me button', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('closet'))
        ->assertOk()
        ->assertSee('Surprise me')
        ->assertSee(route('surprise'), false);
});

test('nobody is sent out in trousers with no shoes', function () {
    $user = User::factory()->create();
    piece($user, ClothingCategory::Tops, 'Oxford shirt');
    piece($user, ClothingCategory::Bottoms, 'Slim chinos');

    $this->actingAs($user)->get(route('surprise'))
        ->assertRedirect(route('closet'))
        ->assertSessionHas('toast', fn (array $toast) => str_contains($toast['message'], 'shoes'));
});

test('colours that clash are never put together when a better match exists', function () {
    $user = User::factory()->create();
    piece($user, ClothingCategory::Bottoms, 'Green trousers', 'Green');
    piece($user, ClothingCategory::Shoes, 'Black sneakers', 'Black');
    $pink = piece($user, ClothingCategory::Tops, 'Pink tee', 'Pink');
    $white = piece($user, ClothingCategory::Tops, 'White tee', 'White');
    $this->actingAs($user);

    foreach (range(1, 30) as $ignored) {
        $ids = tapSurpriseMe($this);

        expect($ids)->toContain($white->id)->not->toContain($pink->id);
    }
});

test('when every combination clashes the user still gets the least bad outfit', function () {
    $user = User::factory()->create();
    piece($user, ClothingCategory::Tops, 'Pink tee', 'Pink');
    piece($user, ClothingCategory::Bottoms, 'Green trousers', 'Green');
    piece($user, ClothingCategory::Shoes, 'Black sneakers', 'Black');
    $this->actingAs($user);

    expect(tapSurpriseMe($this))->toHaveCount(3);
});

test('every outfit is one complete look: one base, shoes, at most one jacket, no extras', function () {
    $user = User::factory()->create();
    foreach (range(1, 3) as $n) {
        piece($user, ClothingCategory::Tops, "Top $n");
        piece($user, ClothingCategory::Bottoms, "Bottoms $n");
        piece($user, ClothingCategory::Dresses, "Dress $n");
        piece($user, ClothingCategory::Shoes, "Shoes $n");
        piece($user, ClothingCategory::Outerwear, "Jacket $n");
        piece($user, ClothingCategory::Accessories, "Belt $n");
    }
    $this->actingAs($user);

    foreach (range(1, 40) as $ignored) {
        $counts = ClothingItem::whereIn('id', tapSurpriseMe($this))->get()
            ->countBy(fn ($item) => $item->category->value);

        expect($counts->get('shoes'))->toBe(1)
            ->and($counts->get('outerwear', 0))->toBeLessThanOrEqual(1)
            ->and($counts->get('accessories', 0))->toBe(0)
            ->and($counts->get('dresses', 0) + $counts->get('tops', 0))->toBe(1)
            ->and($counts->get('dresses', 0) === 1 ? $counts->get('bottoms', 0) : $counts->get('bottoms'))
            ->toBe($counts->get('dresses', 0) === 1 ? 0 : 1);
    }
});
