<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

test('calendar caches the forecast for the saved city and survives an outage', function () {
    config(['services.openweather.key' => 'test']);
    $user = User::factory()->create(['location_label' => 'Vancouver,CA']);
    Http::fakeSequence()->push(['city' => ['timezone' => 0], 'list' => [
        ['dt' => now()->startOfDay()->addHours(12)->timestamp, 'main' => ['temp' => 7.6], 'weather' => [['description' => 'light rain']]],
    ]])->pushStatus(503);
    $this->actingAs($user)->get(route('calendar.index'))->assertOk()->assertSee('8°C light rain');
    $this->get(route('calendar.index'))->assertSee('8°C light rain');
    $user->update(['location_label' => 'Victoria,CA']);
    $this->get(route('calendar.index'))->assertOk()->assertSee('Forecast not available yet');
    Http::assertSentCount(2);
});
