<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Shared rules for a user's name, username, bio and email, used by sign-up and profile settings.
 *
 * Passing a user id lets that user keep their own username and email when updating.
 */
trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'username' => $this->usernameRules($userId),
            'bio' => ['nullable', 'string', 'max:150'],
            'email' => $this->emailRules($userId),
        ];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * First and last names: letters, with a single hyphen or apostrophe
     * allowed between letters (Anne-Marie, O'Brien, D’Souza). The curly
     * apostrophe is accepted because phone keyboards insert it. No digits,
     * spaces or other symbols.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function personNameRules(): array
    {
        return ['required', 'string', 'max:100', "regex:/^\p{L}+(?:['’-]\p{L}+)*$/u"];
    }

    /**
     * Usernames are stored lowercase (NormalizeIdentityInput lowercases the
     * input): 3 to 30 characters of letters, numbers, dots or underscores,
     * starting and ending with a letter or number, with no doubled separators.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function usernameRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'min:3',
            'max:30',
            'regex:/^(?!.*[._]{2})[a-z0-9](?:[a-z0-9._]*[a-z0-9])?$/',
            Rule::notIn(config('veste.reserved_usernames')),
            Rule::unique(User::class)->ignore($userId),
        ];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            Rule::unique(User::class)->ignore($userId),
        ];
    }
}
