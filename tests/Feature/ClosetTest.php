<?php

use App\Enums\ClothingCategory;
use App\Models\ClothingItem;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $this->get(route('closet'))->assertRedirect(route('login'));
});

test('authenticated users can visit their closet', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('closet'))
        ->assertOk()
        ->assertViewIs('closet')
        ->assertSee('A little inspiration to start.')
        ->assertSee('Everyday crewneck')
        ->assertSee('data-category="accessories"', false);
});

test('users only see their own saved pieces in the closet', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    ClothingItem::factory()->create([
        'user_id' => $user->id,
        'name' => 'My linen shirt',
        'category' => ClothingCategory::Tops,
        'image_path' => null,
    ]);
    ClothingItem::factory()->create([
        'user_id' => $otherUser->id,
        'name' => "Someone else's jacket",
        'image_path' => null,
    ]);

    $this->actingAs($user)
        ->get(route('closet'))
        ->assertOk()
        ->assertSee('My linen shirt')
        ->assertDontSee("Someone else's jacket")
        ->assertDontSee('A little inspiration to start.');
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
