<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class CalendarWeather
{
    /** @return array<string, string> */
    public function forecast(?string $city): array
    {
        $key = config('services.openweather.key');
        if (! $city || ! $key) {
            return [];
        }

        return Cache::remember('forecast:'.sha1(strtolower(trim($city))), now()->addMinutes(15), function () use ($city, $key) {
            try {
                $response = Http::timeout(3)->get('https://api.openweathermap.org/data/2.5/forecast', [
                    'q' => $city, 'appid' => $key, 'units' => 'metric',
                ]);
            } catch (ConnectionException) {
                return [];
            }

            $days = [];
            $offset = (int) $response->json('city.timezone', 0);
            foreach ($response->successful() ? (array) $response->json('list') : [] as $slot) {
                $temperature = data_get($slot, 'main.temp');
                if (! is_numeric($temperature) || ! is_numeric(data_get($slot, 'dt'))) {
                    continue;
                }
                $time = (int) $slot['dt'] + $offset;
                $date = gmdate('Y-m-d', $time);
                $distance = abs((int) gmdate('G', $time) - 12);
                if (! isset($days[$date]) || $distance < $days[$date]['distance']) {
                    $description = (string) data_get($slot, 'weather.0.description', '');
                    $days[$date] = ['distance' => $distance, 'summary' => trim(round((float) $temperature).'°C '.$description)];
                }
            }

            return array_map(fn ($day) => $day['summary'], $days);
        });
    }
}
