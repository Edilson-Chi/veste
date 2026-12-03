<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * City search and daily forecasts from Open-Meteo, a free weather service that needs no API key.
 *
 * Results are cached (cities for 6 hours, forecasts for 15 minutes) to limit calls.
 */
class CalendarWeather
{
    /** Searches for up to 8 cities matching the text, for the forecast-city picker. Throws if the service fails. */
    /** @return list<array{label: string, latitude: float, longitude: float}> */
    public function cities(string $query): array
    {
        $cacheKey = 'cities:'.sha1(strtolower(trim($query)));
        if (($cached = Cache::get($cacheKey)) !== null) {
            return $cached;
        }

        $params = ['name' => trim($query), 'count' => 8, 'language' => 'en'];
        // Older profile entries used the City,CC format.
        if (preg_match('/^([^,]+),\s*([a-z]{2})$/i', $query, $parts)) {
            $params['name'] = trim($parts[1]);
            $params['countryCode'] = strtoupper($parts[2]);
        }
        $response = Http::timeout(5)->get('https://geocoding-api.open-meteo.com/v1/search', $params)->throw();
        $cities = [];
        // Places without a name or valid coordinates are skipped.
        foreach ((array) $response->json('results') as $place) {
            if (! isset($place['name']) || ! is_numeric($place['latitude'] ?? null) || ! is_numeric($place['longitude'] ?? null)) {
                continue;
            }
            $cities[] = [
                'label' => implode(', ', array_unique(array_filter([$place['name'], $place['admin1'] ?? null, $place['country_code'] ?? null]))),
                'latitude' => (float) $place['latitude'],
                'longitude' => (float) $place['longitude'],
            ];
        }
        Cache::put($cacheKey, $cities, now()->addHours(6));

        return $cities;
    }

    /** Returns the daily forecast for the user's city, keyed by date. Empty when no city is set or the service fails. */
    /** @return array<string, array{temperature: int, wet: bool, summary: string}> */
    public function forecast(User $user): array
    {
        if (! $user->location_label) {
            return [];
        }

        try {
            $latitude = $user->latitude;
            $longitude = $user->longitude;
            // Without saved coordinates, the city name is looked up and the first match used.
            if ($latitude === null || $longitude === null) {
                $city = $this->cities($user->location_label)[0] ?? null;
                if (! $city) {
                    return [];
                }
                ['latitude' => $latitude, 'longitude' => $longitude] = $city;
            }

            $cacheKey = "daily-forecast:$latitude:$longitude";
            if (($cached = Cache::get($cacheKey)) !== null) {
                return $cached;
            }
            $response = Http::timeout(5)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $latitude, 'longitude' => $longitude, 'timezone' => 'auto',
                'daily' => 'temperature_2m_max,weather_code',
            ])->throw();
        } catch (ConnectionException|RequestException) {
            // A failed weather call never breaks the page; it just shows no forecast.
            return [];
        }

        $days = [];
        foreach ((array) $response->json('daily.time') as $i => $date) {
            $high = $response->json("daily.temperature_2m_max.$i");
            $code = $response->json("daily.weather_code.$i");
            if (! is_numeric($high) || ! is_numeric($code)) {
                continue;
            }
            // Open-Meteo's WMO weather codes turned into short words.
            $description = match ((int) $code) {
                0 => 'Clear', 1, 2 => 'Partly cloudy', 3 => 'Overcast', 45, 48 => 'Fog',
                51, 53, 55, 56, 57 => 'Drizzle', 61, 63, 65, 66, 67, 80, 81, 82 => 'Rain',
                71, 73, 75, 77, 85, 86 => 'Snow', 95, 96, 99 => 'Thunderstorms', default => '',
            };
            $temperature = (int) round((float) $high);
            $days[$date] = ['temperature' => $temperature, 'wet' => $code >= 51, 'summary' => trim("High {$temperature}°C · ".$description, ' ·')];
        }
        // Only a real forecast is cached, so a failure is retried on the next visit.
        if ($days) {
            Cache::put($cacheKey, $days, now()->addMinutes(15));
        }

        return $days;
    }
}
