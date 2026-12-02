<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleCalendarController extends Controller
{
    public const SCOPE = 'https://www.googleapis.com/auth/calendar.events.readonly';

    public function connect(Request $request): RedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return $this->failure('Google Calendar is not configured yet.');
        }

        $state = Str::random(64);
        $request->session()->put('google.connection', ['state' => $state, 'user' => $request->user()->id, 'expires' => now()->addMinutes(10)->timestamp]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => route('google.callback'),
            'response_type' => 'code',
            'scope' => 'openid email '.self::SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]));
    }

    public function callback(Request $request): RedirectResponse
    {
        $pending = $request->session()->pull('google.connection');
        abort_unless($pending && $pending['user'] === $request->user()->id && $pending['expires'] >= time()
            && hash_equals($pending['state'], (string) $request->string('state')), 403);

        if (! $request->filled('code') || $request->has('error')) {
            return $this->failure('Google Calendar connection was cancelled.');
        }

        try {
            $tokens = Http::asForm()->timeout(6)->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => route('google.callback'),
                'grant_type' => 'authorization_code',
                'code' => (string) $request->string('code'),
            ]);
            if (! $tokens->successful() || ! $tokens->json('access_token') || ! in_array(self::SCOPE, explode(' ', (string) $tokens->json('scope')), true)) {
                return $this->failure('Google did not grant calendar access. Please reconnect.');
            }
            $identity = Http::withToken($tokens->json('access_token'))->timeout(6)->get('https://openidconnect.googleapis.com/v1/userinfo');
            if (! $identity->successful() || ! $identity->json('sub') || ! $identity->json('email')) {
                return $this->failure('Google account details could not be verified.');
            }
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

    public function disconnect(Request $request): RedirectResponse
    {
        $request->session()->forget('google.connection');
        $account = $request->user()->googleAccount;
        if ($account) {
            try {
                $revoked = Http::asForm()->timeout(6)->post('https://oauth2.googleapis.com/revoke', ['token' => $account->refresh_token ?? $account->access_token]);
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

    private function failure(string $message): RedirectResponse
    {
        return to_route('google.edit')->withErrors(['google' => $message]);
    }
}
