<?php

use App\Models\User;

// The public pages: home/login, sign up, the old /register address, Terms and Privacy,
// and signed-in users being sent to their closet.

test('a visitor landing on the home page sees the login form', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertViewIs('auth.login')
        ->assertViewHas('canResetPassword', true)
        ->assertSee('Keep me logged in')
        ->assertSee('Create an account');
});

test('the login url shows the same login page', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertViewIs('auth.login');
});

test('a visitor can open the sign up page', function () {
    $this->get(route('signup'))
        ->assertOk()
        ->assertViewIs('auth.signup')
        ->assertSee('Create account')
        ->assertSee('Username');
});

test('the old register url sends visitors to sign up', function () {
    $this->get('/register')->assertRedirect(route('signup'));
});

test('signed in users are sent to their closet instead of the login or sign up pages', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('home'))->assertRedirect('/closet');
    $this->get(route('login'))->assertRedirect('/closet');
    $this->get(route('signup'))->assertRedirect('/closet');
});

test('the terms and privacy pages are public', function () {
    $this->get(route('terms'))->assertOk()->assertSee('Terms');
    $this->get(route('privacy'))->assertOk()->assertSee('Privacy Policy');
});

test('the log in and sign up switch marks the current page', function () {
    $this->get(route('login'))->assertSee('aria-current="page"', false);
    $this->get(route('signup'))->assertSee('aria-current="page"', false);
});
