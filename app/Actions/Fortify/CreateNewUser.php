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
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $input['name'] = trim(
            (string) ($input['name'] ?? trim(
                (string) ($input['first_name'] ?? '').' '.(string) ($input['last_name'] ?? ''),
            )),
        );

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        $nameParts = preg_split('/\s+/', $input['name'], 2) ?: [];

        return User::create([
            'name' => $input['name'],
            'first_name' => $input['first_name'] ?? $nameParts[0],
            'last_name' => $input['last_name'] ?? ($nameParts[1] ?? ''),
            'email' => $input['email'],
            'password' => $input['password'],
        ]);
    }
}
