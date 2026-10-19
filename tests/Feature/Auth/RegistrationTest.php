<?php

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

/**
 * A payload a real user could submit from the sign up form.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validSignup(array $overrides = []): array
{
    return [
        'first_name' => 'Sofia',
        'last_name' => 'Pierre',
        'username' => 'sofia.pierre',
        'email' => 'sofia@example.com',
        'password' => 'Str0ng!Pass',
        'password_confirmation' => 'Str0ng!Pass',
        'terms' => 'on',
        ...$overrides,
    ];
}

test('a new user can sign up and lands on their closet with a welcome message', function () {
    $this->post(route('register.store'), validSignup())
        ->assertSessionHasNoErrors()
        ->assertRedirect('/closet');

    $this->assertAuthenticated();

    $this->get(route('closet'))
        ->assertOk()
        ->assertViewIs('closet')
        ->assertSee('Welcome to Veste, Sofia');
});

test('sign up stores the account with a hashed password, accepted terms and default settings', function () {
    $this->post(route('register.store'), validSignup());

    $user = User::firstWhere('email', 'sofia@example.com');

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Sofia Pierre')
        ->and($user->first_name)->toBe('Sofia')
        ->and($user->last_name)->toBe('Pierre')
        ->and($user->username)->toBe('sofia.pierre')
        ->and($user->password)->not->toBe('Str0ng!Pass')
        ->and(Hash::check('Str0ng!Pass', $user->password))->toBeTrue()
        ->and($user->terms_accepted_at)->not->toBeNull()
        ->and($user->settings->show_starter_pieces)->toBeTrue();
});

test('email and username are saved in lowercase whatever case the user typed', function () {
    $this->post(route('register.store'), validSignup([
        'email' => 'Sofia@Example.COM',
        'username' => 'Sofia.Pierre',
    ]))->assertSessionHasNoErrors();

    $user = User::firstOrFail();

    expect($user->email)->toBe('sofia@example.com')
        ->and($user->username)->toBe('sofia.pierre');
});

test('hyphenated and apostrophe names are accepted', function (string $name) {
    $this->post(route('register.store'), validSignup([
        'first_name' => $name,
        'last_name' => $name,
    ]))->assertSessionHasNoErrors();
})->with(['Anne-Marie', 'Jean-Luc-Pierre', 'Zoë', "O'Brien", 'D’Souza']);

test('sign up shows the right message under the right field', function (array $overrides, string $field, string $message) {
    $this->post(route('register.store'), validSignup($overrides))
        ->assertSessionHasErrors([$field => $message]);

    $this->assertGuest();
    expect(User::count())->toBe(0);
})->with([
    'first name with a digit' => [['first_name' => 'Sofia1'], 'first_name', 'Use letters only. Hyphens and apostrophes are allowed.'],
    'first name with a doubled apostrophe' => [['first_name' => "O''Brien"], 'first_name', 'Use letters only. Hyphens and apostrophes are allowed.'],
    'first name ending in an apostrophe' => [['first_name' => "Brien'"], 'first_name', 'Use letters only. Hyphens and apostrophes are allowed.'],
    'first name with a space' => [['first_name' => 'Mary Jane'], 'first_name', 'Use letters only. Hyphens and apostrophes are allowed.'],
    'first name with a doubled hyphen' => [['first_name' => 'Anne--Marie'], 'first_name', 'Use letters only. Hyphens and apostrophes are allowed.'],
    'first name starting with a hyphen' => [['first_name' => '-Anne'], 'first_name', 'Use letters only. Hyphens and apostrophes are allowed.'],
    'empty first name' => [['first_name' => ''], 'first_name', 'Enter your first name.'],
    'empty last name' => [['last_name' => ''], 'last_name', 'Enter your last name.'],
    'username too short' => [['username' => 'ab'], 'username', 'Use at least 3 characters.'],
    'username with a space' => [['username' => 'sofia pierre'], 'username', 'Use letters, numbers, dots or underscores.'],
    'username with a symbol' => [['username' => 'sofia!'], 'username', 'Use letters, numbers, dots or underscores.'],
    'username with doubled dots' => [['username' => 'sofia..p'], 'username', 'Use letters, numbers, dots or underscores.'],
    'username ending in a dot' => [['username' => 'sofia.'], 'username', 'Use letters, numbers, dots or underscores.'],
    'reserved username' => [['username' => 'admin'], 'username', 'That username is not available.'],
    'empty username' => [['username' => ''], 'username', 'Choose a username.'],
    'malformed email' => [['email' => 'not-an-email'], 'email', 'Enter a valid email, like name@example.com.'],
    'empty email' => [['email' => ''], 'email', 'Enter your email.'],
    'password shorter than 8' => [['password' => 'Sh0rt!x', 'password_confirmation' => 'Sh0rt!x'], 'password', 'Use at least 8 characters.'],
    'password without upper and lower case' => [['password' => 'alllowercase1!', 'password_confirmation' => 'alllowercase1!'], 'password', 'Add at least 1 uppercase and 1 lowercase letter.'],
    'password without a number' => [['password' => 'NoNumbers!!', 'password_confirmation' => 'NoNumbers!!'], 'password', 'Add at least 1 number.'],
    'password without a symbol' => [['password' => 'NoSymbols123', 'password_confirmation' => 'NoSymbols123'], 'password', 'Add at least 1 special character, like ! or #.'],
    'passwords that differ' => [['password_confirmation' => 'Different1!'], 'password_confirmation', "Passwords don't match."],
    'terms not accepted' => [['terms' => ''], 'terms', 'Please accept the Terms and Privacy Policy to continue.'],
]);

test('an email that is already registered is refused, whatever its letter case', function () {
    User::factory()->create(['email' => 'sofia@example.com']);

    $this->post(route('register.store'), validSignup(['email' => 'SOFIA@example.com']))
        ->assertSessionHasErrors(['email' => 'An account with this email already exists.']);

    expect(User::count())->toBe(1);
});

test('a username that is taken is refused, whatever its letter case', function () {
    User::factory()->create(['username' => 'sofia.pierre']);

    $this->post(route('register.store'), validSignup(['username' => 'Sofia.Pierre']))
        ->assertSessionHasErrors(['username' => 'That username is taken.']);

    expect(User::count())->toBe(1);
});

test('sign up does not require email verification to reach the closet', function () {
    $this->post(route('register.store'), validSignup());

    $this->get(route('closet'))->assertOk();
});

test('sign up is rate limited per visitor', function () {
    foreach (range(1, 10) as $attempt) {
        $this->post(route('register.store'), validSignup(['email' => 'not-an-email']));
    }

    $this->post(route('register.store'), validSignup())->assertTooManyRequests();
});

test('registration uses Fortify JSON responses without flashing a Blade welcome message', function () {
    $this->postJson(route('register.store'), validSignup())
        ->assertCreated()
        ->assertSessionMissing('toast');

    $this->assertAuthenticated();
});
