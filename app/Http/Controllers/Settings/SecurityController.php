<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The Security settings section: changing the account password.
 */
class SecurityController extends Controller
{
    /**
     * Update the user's password.
     *
     * PasswordUpdateRequest has already checked the current password and the
     * new password's strength; the User model hashes it when saving.
     */
    public function update(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->update($request->safe()->only('password'));

        return back()->with('toast', ['type' => 'success', 'message' => __('Password updated.')]);
    }
}
