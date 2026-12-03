<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Connects and disconnects a user's Google Calendar using Google's OAuth sign-in.
 *
 * Flow: connect() sends the user to Google, Google sends them back to callback()
 * with a one-time code, and callback() swaps that code for access tokens.
 */
class GoogleCalendarController extends Controller
{
    /** Read-only access to calendar events; Veste never changes the user's Google Calendar. */
    public const SCOPE = 'https://www.googleapis.com/auth/calendar.events.readonly';

    /**
     * Sends the user to Google's consent screen.
     */
    public function connect(Request $request): RedirectResponse
    {
        // Without the Google app's id and secret in .env there is nothing to connect to.
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return $this->failure('Google Calendar is not configured yet.');
        }

        // A random "state" value, checked in callback(), proves the reply belongs to
        // this user's request (protects against forged callbacks). It expires in 10 minutes.
        $state = Str::random(64);
        $request->session()->put('google.connection', ['state' => $state, 'user' => $request->user()->id, 'expires' => now()->addMinutes(10)->timestamp]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => route('google.callback'),
            'response_type' => 'code',
            'scope' => 'openid email '.self::SCOPE,
            // "offline" + "consent" make Google return a refresh token, so access
            // can be renewed later without asking the user again.
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]));
    }

    /**
     * Handles Google sending the user back, and saves the account if access was granted.
     */
    public function callback(Request $request): RedirectResponse
    {
        // pull() reads and removes the saved state, so each callback can be used once.
        // The request is refused unless it is the same user, not expired, and the state matches.
        $pending = $request->session()->pull('google.connection');
        abort_unless($pending && $pending['user'] === $request->user()->id && $pending['expires'] >= time()
            && hash_equals($pending['state'], (string) $request->string('state')), 403);

        if (! $request->filled('code') || $request->has('error')) {
            return $this->failure('Google Calendar connection was cancelled.');
        }

        try {
            // Swaps the one-time code for access and refresh tokens.
            $tokens = Http::asForm()->timeout(6)->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => route('google.callback'),
                'grant_type' => 'authorization_code',
                'code' => (string) $request->string('code'),
            ]);
            // The user can untick calendar access on Google's screen, so the granted scope is checked.
            if (! $tokens->successful() || ! $tokens->json('access_token') || ! in_array(self::SCOPE, explode(' ', (string) $tokens->json('scope')), true)) {
                return $this->failure('Google did not grant calendar access. Please reconnect.');
            }
            // Asks Google which account was connected (its id and email).
            $identity = Http::withToken($tokens->json('access_token'))->timeout(6)->get('https://openidconnect.googleapis.com/v1/userinfo');
            if (! $identity->successful() || ! $identity->json('sub') || ! $identity->json('email')) {
                return $this->failure('Google account details could not be verified.');
            }
            // One Google account per user: reconnecting replaces the old tokens.
            $request->user()->googleAccount()->updateOrCreate([], [
                'google_id' => $identity->json('sub'),
                'email' => $identity->json('email'),
                'access_token' => $tokens->json('access_token'),
                'refresh_token' => $tokens->json('refresh_token'),
                'token_expires_at' => now()->addSeconds((int) $tokens->json('expires_in')),
                'scopes' => $tokens->json('scope'),
            ]);
        } catch (ConnectionException) {
            return $this->failure('Google could not be reached. Try again.');
        }

        return to_route('google.edit');
    }

    /**
     * Revokes Veste's access at Google, then deletes the saved account and tokens.
     */
    public function disconnect(Request $request): RedirectResponse
    {
        $request->session()->forget('google.connection');
        $account = $request->user()->googleAccount;
        if ($account) {
            try {
                // Revoking the refresh token also ends every access token made from it.
                $revoked = Http::asForm()->timeout(6)->post('https://oauth2.googleapis.com/revoke', ['token' => $account->refresh_token ?? $account->access_token]);
                // "invalid_token" means Google already forgot it, which is fine to treat as revoked.
                if (! $revoked->successful() && $revoked->json('error') !== 'invalid_token') {
                    return $this->failure('Google could not revoke access. Try disconnecting again.');
                }
            } catch (ConnectionException) {
                return $this->failure('Google could not be reached. Try disconnecting again.');
            }
            $account->delete();
        }

        return to_route('google.edit');
    }

    /**
     * Goes back to the Google Calendar settings page and shows an error message.
     */
    private function failure(string $message): RedirectResponse
    {
        return to_route('google.edit')->withErrors(['google' => $message]);
    }
}
