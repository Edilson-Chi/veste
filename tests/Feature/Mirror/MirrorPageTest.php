<?php

use App\Enums\ClothingCategory;
use App\Models\ClothingItem;
use App\Models\User;

// The Mirror page: access rules, the empty-closet prompt, and the canvas script and component.

test('no folder in public/ hides the /mirror page address', function () {
    expect(file_exists(public_path('mirror')))->toBeFalse();
});

test('guests are sent to log in', function () {
    $this->get(route('mirror'))->assertRedirect(route('login'));
});

test('unverified users are held back once verification is switched on', function () {
    config(['veste.require_email_verification' => true]);

    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('mirror'))
        ->assertRedirect(route('verification.notice'));
});

test('show offers a way to add pieces when the closet is empty', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('mirror'))
        ->assertOk()
        ->assertViewIs('mirror.show')
        ->assertSee('Nothing to style yet')
        ->assertSee(route('clothing.create'))
        ->assertDontSee('data-test="mirror-canvas"', false);
});

test('show loads the Mirror script and component when there are pieces', function () {
    $user = User::factory()->create();
    ClothingItem::factory()->for($user)->create();

    $this->actingAs($user)
        ->get(route('mirror'))
        ->assertOk()
        ->assertSee('js/mirror.js?v=', false)
        ->assertSee('x-data="mirror(', false)
        ->assertSee('data-test="mirror-canvas"', false);
});

test('show has no box for pasting in or showing outfit data', function () {
    $user = User::factory()->create();
    ClothingItem::factory()->for($user)->create();

    $this->actingAs($user)
        ->get(route('mirror'))
        ->assertDontSee('outfit-import', false)
        ->assertDontSee('outfit-export', false)
        ->assertDontSee('Load outfit data')
        ->assertSee('Clear');
});

test('show lists only the signed-in user\'s pieces', function () {
    $user = User::factory()->create();
    $mine = ClothingItem::factory()->for($user)->create(['name' => 'My shirt']);
    ClothingItem::factory()->create(['name' => 'Someone else\'s coat']);

    $response = $this->actingAs($user)->get(route('mirror'));

    expect($response->viewData('pieces')->pluck('id')->all())->toBe([$mine->id]);
    $response->assertDontSee('Someone else\'s coat');
});

test('show orders pieces by category, then by name', function () {
    $user = User::factory()->create();
    ClothingItem::factory()->for($user)->inCategory(ClothingCategory::Shoes)->create(['name' => 'Boots']);
    ClothingItem::factory()->for($user)->inCategory(ClothingCategory::Tops)->create(['name' => 'Tee']);
    ClothingItem::factory()->for($user)->inCategory(ClothingCategory::Tops)->create(['name' => 'Blouse']);
    ClothingItem::factory()->for($user)->inCategory(ClothingCategory::Bottoms)->create(['name' => 'Jeans']);

    $names = $this->actingAs($user)->get(route('mirror'))->viewData('pieces')->pluck('name')->all();

    expect($names)->toBe(['Blouse', 'Tee', 'Jeans', 'Boots']);
});

test('show passes every category with a readable label', function () {
    $user = User::factory()->create();
    ClothingItem::factory()->for($user)->create();

    $categories = $this->actingAs($user)->get(route('mirror'))->viewData('categories');

    expect($categories)->toBe(array_map(
        fn (ClothingCategory $category) => ['value' => $category->value, 'label' => ucfirst($category->value)],
        ClothingCategory::cases(),
    ));
});

test('present gives each piece the shared fields and its cut-out link', function () {
    $user = User::factory()->create();
    $item = ClothingItem::factory()->for($user)->inCategory(ClothingCategory::Tops)
        ->create(['name' => 'Linen shirt', 'colour' => 'White']);

    $pieces = $this->actingAs($user)->get(route('mirror'))->viewData('pieces');

    expect($pieces->all())->toBe([[
        'id' => $item->id,
        'name' => 'Linen shirt',
        'category' => 'tops',
        'colour' => 'White',
        'image' => route('mirror.cutout', $item),
    ]]);
});

test('present leaves the image empty when a piece has no photo of its own', function () {
    $user = User::factory()->create();
    ClothingItem::factory()->for($user)->create(['image_path' => null]);

    $pieces = $this->actingAs($user)->get(route('mirror'))->viewData('pieces');

    expect($pieces->first()['image'])->toBeNull();
});

test('the main menu links to Mirror', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('closet'))
        ->assertSee('href="'.route('mirror').'"', false)
        ->assertSee('Mirror');
});

test('each user gets their own draft in the browser', function () {
    $user = User::factory()->create();
    ClothingItem::factory()->for($user)->create();

    $this->actingAs($user)
        ->get(route('mirror'))
        ->assertSee('veste.mirror.draft.'.$user->id);
});
