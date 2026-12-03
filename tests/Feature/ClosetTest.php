<?php

use App\Models\ClothingItem;
use App\Models\User;

// The Closet page: access rules, email verification switch, and search and category filters.

test('guests are redirected to the login page', function () {
    $this->get(route('closet'))->assertRedirect(route('login'));
});

test('authenticated users can visit their closet', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('closet'))->assertOk();
});

test('users who have not verified their email can still reach their closet while verification is off', function () {
    $this->actingAs(User::factory()->unverified()->create());

    $this->get(route('closet'))->assertOk();
});

test('unverified users are held at the verification prompt once verification is switched on', function () {
    config(['veste.require_email_verification' => true]);

    $this->actingAs(User::factory()->unverified()->create());

    $this->get(route('closet'))->assertRedirect(route('verification.notice'));
});

test('closet search and filters combine and only show the owners matching pieces', function () {
    $user = User::factory()->create();
    $matching = ClothingItem::factory()->for($user)->create([
        'name' => 'Linen shirt', 'colour' => 'Navy blue', 'category' => 'tops',
    ]);
    ClothingItem::factory()->for($user)->create([
        'name' => 'Linen trousers', 'colour' => 'Navy blue', 'category' => 'bottoms',
    ]);
    ClothingItem::factory()->for($user)->create([
        'name' => 'Linen blouse', 'colour' => 'Red', 'category' => 'tops',
    ]);
    ClothingItem::factory()->for($user)->create([
        'name' => 'Cotton shirt', 'colour' => 'Navy blue', 'category' => 'tops',
    ]);
    ClothingItem::factory()->create([
        'name' => 'Linen shirt', 'colour' => 'Navy blue', 'category' => 'tops',
    ]);

    $this->actingAs($user)->get(route('closet', [
        'search' => 'LINEN blue', 'category' => 'tops',
    ]))->assertOk()->assertViewHas('items', fn ($items) => $items->modelKeys() === [$matching->id])
        ->assertSee('value="LINEN blue"', false);
});

test('no matching pieces is distinct from an empty closet and clearing restores pieces', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('closet'))->assertSee('Your closet is empty');
    ClothingItem::factory()->for($user)->create(['name' => 'Wool coat']);

    $this->get(route('closet', ['search' => 'sandals']))->assertOk()
        ->assertSee('No matching pieces')->assertDontSee('Your closet is empty');
    $this->get(route('closet'))->assertSee('Wool coat')->assertDontSee('No matching pieces');
});

test('closet filters reject invalid input', function (array $filters) {
    $this->actingAs(User::factory()->create())->getJson(route('closet', $filters))
        ->assertUnprocessable();
})->with([
    [['category' => 'invalid']],
    [['search' => ['unexpected']]],
    [['search' => str_repeat('a', 256)]],
]);

test('the single search bar matches piece types and keeps other users pieces private', function () {
    $user = User::factory()->create();
    $matching = ClothingItem::factory()->for($user)->create([
        'name' => 'Everyday pair', 'category' => 'shoes', 'colour' => 'Black',
    ]);
    ClothingItem::factory()->for($user)->create(['category' => 'tops']);
    ClothingItem::factory()->create(['category' => 'shoes', 'colour' => 'Black']);

    $this->actingAs($user)->get(route('closet', ['search' => 'black shoes']))
        ->assertOk()->assertViewHas('items', fn ($items) => $items->modelKeys() === [$matching->id]);
});
