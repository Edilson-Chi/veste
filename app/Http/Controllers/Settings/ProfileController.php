<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Mirror\MirrorController;
use App\Services\CalendarWeather;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;

/**
 * The Profile settings page: name, email, forecast city and account deletion.
 */
class ProfileController extends Controller
{
    /**
     * Searches city names for the forecast-city picker (GET ?q=...).
     *
     * Returns a 503 error with a message when the city service cannot be reached.
     */
    public function cities(Request $request, CalendarWeather $weather): JsonResponse
    {
        $query = $request->validate(['q' => ['required', 'string', 'min:2', 'max:120']])['q'];
        try {
            return response()->json($weather->cities($query));
        } catch (ConnectionException|RequestException) {
            return response()->json(['message' => 'City search is unavailable. Please retry.'], 503);
        }
    }

    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): View
    {
        return view('settings.profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());
        // Saved coordinates are cleared when the city is removed, or changed by typing
        // instead of picking from the list; the forecast then looks the city up by name.
        if (! $user->location_label || ($user->isDirty('location_label') && ! $request->filled('latitude'))) {
            $user->latitude = null;
            $user->longitude = null;
        }

        // A new email address has to be verified again.
        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return to_route('profile.edit')
            ->with('toast', ['type' => 'success', 'message' => __('Profile updated.')]);
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Photo files are deleted first. If any file cannot be removed, the account is
        // kept and a 503 asks the user to retry, so no private photo is left behind.
        foreach ($user->clothingItems()->lazyById() as $item) {
            $paths = [MirrorController::cutoutPath($item), $item->source_photo_path];
            // Starter piece images are shared by all users, so only the user's own uploads are deleted.
            if ($item->starter_piece_id === null) {
                $paths[] = $item->image_path;
            }
            abort_unless(Storage::delete(array_values(array_filter($paths))), 503, 'Photo removal failed. Please retry.');
        }
        if ($user->avatar_path) {
            abort_unless(Storage::delete($user->avatar_path), 503, 'Avatar removal failed. Please retry.');
        }

        // Any password-reset token is removed, the user is signed out and the account deleted
        // together; the database removes their closet, outfits and calendar with it.
        DB::transaction(function () use ($user) {
            Password::broker()->deleteToken($user);
            Auth::logout();
            $user->delete();
        });

        // The old session is ended so it cannot be reused.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
