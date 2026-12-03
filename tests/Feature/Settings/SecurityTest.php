<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

// Security settings: changing the password and confirming it takes effect.

test('security page is displayed once the password is confirmed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertViewIs('settings.security')
        ->assertSee('Current password');
});

test('security tab contains account actions without a confirmation detour', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('security.edit'))->assertOk()->assertSee('Current password')->assertSee('delete-user-button')->assertSee('confirm-logout-user-button');
    $this->get(route('profile.edit'))->assertDontSee('delete-user-button')->assertDontSee('confirm-logout-user-button');
});

test('password can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'New-Passw0rd!',
            'password_confirmation' => 'New-Passw0rd!',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('security.edit'));

    expect(Hash::check('New-Passw0rd!', $user->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'New-Passw0rd!',
            'password_confirmation' => 'New-Passw0rd!',
        ]);

    $response
        ->assertSessionHasErrors('current_password')
        ->assertRedirect(route('security.edit'));
});

test('only the new password works after changing it and signing out', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'New-Passw0rd!',
        'password_confirmation' => 'New-Passw0rd!',
    ])->assertSessionHasNoErrors();
    $this->post(route('logout'));
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'New-Passw0rd!'])->assertRedirect('/closet');
    $this->assertAuthenticatedAs($user);
});
