<?php

use App\Models\User;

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
