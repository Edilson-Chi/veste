<?php

namespace App\Mirror;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * An outfit saved from the Mirror canvas, in the shared Sprint 2 format:
 *   { "name": "...", "items": [{ "clothing_id", "x", "y", "width", "height", "z_index" }] }
 *
 * Placement is in percent of the canvas so the outfit looks the same on any
 * screen. The browser keeps values in range too, but anything it sends can be
 * changed, so every value is checked again here. Whether the pieces belong to
 * the user is checked by OutfitController (403).
 */
class SaveOutfitRequest extends FormRequest
{
    /** The most pieces one outfit can hold. */
    public const MAX_PIECES = 30;

    /**
     * The rules for the outfit's name and each placed piece. Positions may go a little
     * off the canvas (down to -50%) so a piece can be partly dragged out.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', $this->uniqueNameForUser(...)],
            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_PIECES],
            'items.*' => ['required', 'array:clothing_id,x,y,width,height,z_index'],
            'items.*.clothing_id' => ['required', 'integer', 'distinct'],
            'items.*.x' => ['required', 'numeric', 'between:-50,100'],
            'items.*.y' => ['required', 'numeric', 'between:-50,100'],
            'items.*.width' => ['required', 'numeric', 'between:5,100'],
            'items.*.height' => ['required', 'numeric', 'between:5,100'],
            'items.*.z_index' => ['required', 'integer', 'between:0,'.self::MAX_PIECES],
        ];
    }

    /**
     * Plain-language error messages shown on the Mirror page.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Give your outfit a name.',
            'name.max' => 'Keep the name to 100 characters or fewer.',
            'items.required' => 'Add at least one piece to the canvas before saving.',
            'items.min' => 'Add at least one piece to the canvas before saving.',
            'items.max' => 'An outfit can hold up to :max pieces.',
            'items.*.clothing_id.distinct' => 'Each piece can only be placed once in an outfit.',
        ];
    }

    /**
     * Outfit names are unique per user, ignoring letter case. The database
     * enforces the same rule with a unique index on (user_id, lower(name)).
     */
    private function uniqueNameForUser(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        /** @var User $user */
        $user = $this->user();

        // Compared here, not with SQL lower(), because SQLite's lower() only
        // handles A to Z, so accented names would slip past this check there.
        $wanted = mb_strtolower(trim($value));

        $taken = $user->outfits()
            ->pluck('name')
            ->contains(fn (string $name) => mb_strtolower($name) === $wanted);

        if ($taken) {
            $fail('You already have an outfit with this name.');
        }
    }
}
