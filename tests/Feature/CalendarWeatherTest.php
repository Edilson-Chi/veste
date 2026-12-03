<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

// Forecasts from Open-Meteo (faked with Http::fake): city changes, caching, old city labels and outages.

test('a city selection changes the forecast and cached forecasts survive repeat visits', function () {
    $user = User::factory()->create(['username' => 'wardrobeuser']);
    Http::fakeSequence()->push(['results' => [
        ['name' => 'Kamloops', 'admin1' => 'British Columbia', 'country_code' => 'CA', 'latitude' => 50.67, 'longitude' => -120.34],
    ]])->push(['daily' => ['time' => [now()->toDateString()], 'temperature_2m_max' => [7.6], 'weather_code' => [61]]])
        ->push(['daily' => ['time' => [now()->toDateString()], 'temperature_2m_max' => [20], 'weather_code' => [0]]]);
    $city = $this->actingAs($user)->getJson(route('forecast.cities', ['q' => 'Kamloops']))->assertOk()->json('0');
    expect($city['label'])->toBe('Kamloops, British Columbia, CA');
    $profile = $user->only('name', 'username', 'email');
    $this->patch(route('profile.update'), $profile + ['location_label' => $city['label'], 'latitude' => $city['latitude'], 'longitude' => $city['longitude']])->assertSessionHasNoErrors();
    $this->get(route('calendar.index'))->assertOk()->assertSee('High 8°C · Rain');
    $this->get(route('calendar.index'))->assertSee('High 8°C · Rain');
    $this->patch(route('profile.update'), $profile + ['location_label' => 'Victoria, BC, CA', 'latitude' => 48.43, 'longitude' => -123.37])->assertSessionHasNoErrors();
    $this->get(route('calendar.index'))->assertSee('High 20°C · Clear')->assertDontSee('High 8°C');
    Http::assertSentCount(3);
});

test('legacy city labels resolve without an api key and a forecast outage can be retried', function () {
    $user = User::factory()->create(['location_label' => 'Kamloops,CA']);
    Http::fakeSequence()->push(['results' => [['name' => 'Kamloops', 'latitude' => 50.67, 'longitude' => -120.34]]])
        ->pushStatus(503)->push(['daily' => ['time' => [now()->toDateString()], 'temperature_2m_max' => [3], 'weather_code' => [71]]]);
    $this->actingAs($user)->get(route('calendar.index'))->assertOk()->assertSee('Forecast not available yet');
    $this->get(route('calendar.index'))->assertSee('High 3°C · Snow');
});
