<?php

use App\Models\User;
use Laravel\Fortify\Features;

// Logging in: case-insensitive email, returning to the page the user wanted,
// one message for any wrong details, and the "Keep me logged in" cookie.

test('users can log in from the landing page and are welcomed back in their closet', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/closet');

    $this->assertAuthenticated();

    $this->get(route('closet'))
        ->assertOk()
        ->assertSee('Welcome back');
});

test('login ignores the letter case of the email', function () {
    $user = User::factory()->create(['email' => 'sofia@example.com']);

    $this->post(route('login.store'), [
        'email' => 'Sofia@Example.COM',
        'password' => 'password',
    ])->assertRedirect('/closet');

    $this->assertAuthenticatedAs($user);
});

test('a user who was sent to a protected page returns there after logging in', function () {
    $user = User::factory()->create();

    $this->get(route('appearance.edit'))->assertRedirect(route('login'));

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('appearance.edit'));
});

test('a wrong password and an unknown email give the same message', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => 'Email or password is incorrect.']);

    $this->post(route('login.store'), ['email' => 'nobody@example.com', 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => 'Email or password is incorrect.']);

    $this->assertGuest();
});

test('keep me logged in sets a remember cookie that lasts about 30 days', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'remember' => 'on',
    ]);

    $cookie = collect($response->headers->getCookies())
        ->first(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web_'));

    expect($cookie)->not->toBeNull()
        ->and($cookie->getExpiresTime())->toBeBetween(
            now()->addDays(29)->getTimestamp(),
            now()->addDays(31)->getTimestamp(),
        );
});

test('without keep me logged in no remember cookie is set', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $names = collect($response->headers->getCookies())->map->getName();

    expect($names->contains(fn ($name) => str_starts_with($name, 'remember_web_')))->toBeFalse();
});

test('sessions are configured to expire after 30 idle minutes', function () {
    expect(config('session.lifetime'))->toBe(30);
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('users can logout and return to the login page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('login uses Fortify JSON responses without flashing a Blade welcome message', function () {
    $user = User::factory()->create();

    $this->postJson(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk()
        ->assertExactJson(['two_factor' => false])
        ->assertSessionMissing('toast');

    $this->assertAuthenticatedAs($user);
});

test('login honors the Fortify redirect configuration', function () {
    config(['fortify.redirects.login' => '/settings/profile']);
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/settings/profile')
        ->assertSessionHas('toast.message', 'Welcome back');
});
