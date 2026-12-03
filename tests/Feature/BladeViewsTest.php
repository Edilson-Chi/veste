<?php

use App\Models\User;

// Smoke tests that key Blade pages render their content, choices and errors.

test('home preserves its content as a server rendered view', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertViewIs('auth.login')
        ->assertSee('Log in')
        ->assertDontSee('data-page=', false);
});

test('appearance settings render all theme choices', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('appearance.edit'))
        ->assertOk()
        ->assertViewIs('settings.appearance')
        ->assertSee('Colour theme')
        ->assertSee('x-data="appearance()"', false);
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
        'username' => 'testuser',
        'email' => $user->email,
    ])->assertSessionHas('toast.message', 'Profile updated.');

    $this->get(route('profile.edit'))->assertSee('Profile updated.');
});
