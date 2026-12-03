<?php

use App\Models\User;
use Illuminate\Testing\TestResponse;

// Login lockout (FR010-LS010): 5 failures lock the email and IP pair for 15 minutes,
// a success resets the count, and successful logins never lock anyone out.

/**
 * Submit the login form with a wrong password the given number of times.
 */
function failLogin(mixed $test, string $email, int $times): void
{
    foreach (range(1, $times) as $attempt) {
        $test->post(route('login.store'), ['email' => $email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'Email or password is incorrect.']);
    }
}

/**
 * A locked account answers the correct password with the lockout message
 * (never the "incorrect" one) and stays signed out. Browsers get a redirect
 * back to the form with the message; JSON clients get a 429.
 */
function expectLocked(TestResponse $response): void
{
    $response->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toStartWith('Too many failed login attempts.');
}

test('five failed logins lock the account, even for the correct password', function () {
    $user = User::factory()->create();

    failLogin($this, $user->email, 5);

    expectLocked($this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']));

    $this->assertGuest();
});

test('the lockout message tells the user how long to wait, and API clients get a 429', function () {
    $user = User::factory()->create();

    failLogin($this, $user->email, 5);

    $this->postJson(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertTooManyRequests()
        ->assertJsonValidationErrors(['email' => 'Too many failed login attempts. Try again in 15 min.']);
});

test('the lock lasts 15 minutes from the fifth failure', function () {
    $user = User::factory()->create();

    failLogin($this, $user->email, 5);

    $this->travel(14)->minutes();
    expectLocked($this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']));

    $this->travel(2)->minutes();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/closet');

    $this->assertAuthenticated();
});

test('four failures do not lock the account', function () {
    $user = User::factory()->create();

    failLogin($this, $user->email, 4);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/closet');

    $this->assertAuthenticated();
});

test('a successful login resets the failure count', function () {
    $user = User::factory()->create();

    failLogin($this, $user->email, 4);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->post(route('logout'));

    failLogin($this, $user->email, 4);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/closet');
});

test('many successful logins never lock an account out', function () {
    $user = User::factory()->create();

    foreach (range(1, 8) as $attempt) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/closet');
        $this->post(route('logout'));
    }
});

test('locking one account does not lock another', function () {
    $victim = User::factory()->create();
    $other = User::factory()->create();

    failLogin($this, $victim->email, 5);

    $this->post(route('login.store'), ['email' => $other->email, 'password' => 'password'])
        ->assertRedirect('/closet');
});

test('the lock is keyed on email and ip, so another address cannot lock the owner out', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
    }

    expectLocked($this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'password']));

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.4'])
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/closet');
});

test('the lock applies whatever letter case the email is typed in', function () {
    $user = User::factory()->create(['email' => 'sofia@example.com']);

    foreach (['sofia@example.com', 'SOFIA@example.com', 'Sofia@Example.com', 'sofia@example.com', 'SOFIA@EXAMPLE.COM'] as $email) {
        $this->post(route('login.store'), ['email' => $email, 'password' => 'wrong-password']);
    }

    expectLocked($this->post(route('login.store'), ['email' => 'sofia@example.com', 'password' => 'password']));
});
