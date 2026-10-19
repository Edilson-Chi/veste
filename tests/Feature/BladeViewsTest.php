<?php

use App\Models\User;

test('home preserves its content as a server rendered view', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertViewIs('welcome')
        ->assertSee('<h1>Hello World</h1>', false)
        ->assertDontSee('data-page=', false);
});

test('appearance settings render all theme choices', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('appearance.edit'))
        ->assertOk()
        ->assertViewIs('settings.appearance')
        ->assertSee('data-appearance-choice="light"', false)
        ->assertSee('data-appearance-choice="dark"', false)
        ->assertSee('data-appearance-choice="system"', false);
});

test('login validation errors render in the Blade form', function () {
    $this->followingRedirects()->from(route('login'))->post(route('login.store'), [
        'email' => 'missing@example.com',
        'password' => 'incorrect',
    ])->assertOk()
        ->assertSee('missing@example.com')
        ->assertSee('id="email-error"', false);
});

test('profile update status is rendered after redirect', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.update'), [
        'name' => 'Updated name',
        'email' => $user->email,
    ])->assertSessionHas('status', 'Profile updated.');

    $this->get(route('profile.edit'))->assertSee('Profile updated.');
});

test('unused default landing template still renders', function () {
    $this->assertStringContainsString("Let's get started", view('laravel-default')->render());
});
