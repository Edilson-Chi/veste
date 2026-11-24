<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * Validation lives here, on the server, because it is the only check that
     * cannot be bypassed. The sign up form's live checklist is a convenience
     * that mirrors these rules.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        $input['name'] = trim(
            (string) ($input['name'] ?? trim(
                (string) ($input['first_name'] ?? '').' '.(string) ($input['last_name'] ?? ''),
            )),
        );

        Validator::make($input, [
            'name' => $this->nameRules(),
            'username' => $this->usernameRules(),
            'email' => $this->emailRules(),
            'password' => $this->passwordRules(confirmed: false),
            'password_confirmation' => ['required', 'same:password'],
            'terms' => ['accepted'],
        ], $this->messages())->validate();

        $nameParts = preg_split('/\s+/', $input['name'], 2) ?: [];

        return User::create([
            'name' => $input['name'],
<<<<<<< HEAD
            'username' => $input['username'],
=======
            'first_name' => $input['first_name'] ?? $nameParts[0],
            'last_name' => $input['last_name'] ?? ($nameParts[1] ?? ''),
>>>>>>> a6fc44e6c6548faaa14cd6060ddf4c04e66d4b2b
            'email' => $input['email'],
            'password' => $input['password'],
            'terms_accepted_at' => now(),
        ]);
    }

    /**
     * Error copy taken from the proposal's mockups where it gives one.
     *
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'name.required' => 'Enter your name',
            'name.regex' => 'Use letters only. Hyphens and apostrophes are allowed.',
            'username.required' => 'Choose a username.',
            'username.min' => 'Use at least 3 characters.',
            'username.max' => 'Use 30 characters or fewer.',
            'username.regex' => 'Use letters, numbers, dots or underscores.',
            'username.not_in' => 'That username is not available.',
            'username.unique' => 'That username is taken.',
            'email.required' => 'Enter your email.',
            'email.email' => 'Enter a valid email, like name@example.com.',
            'email.unique' => 'An account with this email already exists.',
            'password.required' => 'Enter a password.',
            'password_confirmation.required' => 'Confirm your password.',
            'password_confirmation.same' => "Passwords don't match.",
            'terms.accepted' => 'Please accept the Terms and Privacy Policy to continue.',
        ];
    }
}
