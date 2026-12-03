<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the delete-account form, which asks for the current password as confirmation.
 */
class ProfileDeleteRequest extends FormRequest
{
    use PasswordValidationRules;

    /** Keeps these errors separate so they show inside the delete-account box only. */
    protected $errorBag = 'accountDeletion';

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
        ];
    }
}
