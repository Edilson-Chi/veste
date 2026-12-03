<?php

use App\Http\Controllers\Settings\GoogleCalendarController;
use App\Models\User;
use Illuminate\Support\Facades\Http;

// Connecting and disconnecting Google Calendar (Google's servers are faked).

test('connecting requires matching single use state and disconnect revokes access', function () {
    config(['services.google.client_id' => 'client', 'services.google.client_secret' => 'secret']);
    Http::preventStrayRequests();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'access', 'refresh_token' => 'refresh', 'scope' => GoogleCalendarController::SCOPE, 'expires_in' => 3600]),
        'openidconnect.googleapis.com/*' => Http::response(['sub' => '123', 'email' => 'wardrobe@example.com']),
        'oauth2.googleapis.com/revoke' => Http::response([]),
    ]);
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('google.callback', ['state' => 'invalid']))->assertForbidden();
    $this->post(route('google.connect'))->assertRedirectContains('accounts.google.com');
    $callback = route('google.callback', ['state' => session('google.connection.state'), 'code' => 'code']);
    $this->get($callback)->assertRedirect(route('google.edit'));
    $this->get(route('google.edit'))->assertSee('wardrobe@example.com');
    $this->get($callback)->assertForbidden();
    $this->delete(route('google.disconnect'))->assertRedirect(route('google.edit'));
    expect($user->googleAccount()->exists())->toBeFalse();
    Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/revoke' && $request['token'] === 'refresh');
});
