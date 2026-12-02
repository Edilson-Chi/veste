<?php

namespace App\Http\Controllers;

use App\Services\CalendarWeather;
use App\Services\OutfitSuggestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class OutfitSuggestionController extends Controller
{
    public function index(): View
    {
        return view('suggestions');
    }

    public function generate(
        OutfitSuggestionService $service, CalendarWeather $weather
    ): JsonResponse {
        $user = auth()->user();

        if ($user === null) {
            abort(401);
        }

        $useWeather = $user->settings->weather_matched_suggestions ?? true;
        $forecast = $useWeather ? $weather->forecast($user) : [];
        $today = $forecast ? reset($forecast) : null;
        $suggestions = $service->suggest($user->id, weather: $today);

        return response()->json([
            'suggestions' => $suggestions,
            'forecast' => $today ? $user->location_label.' · '.$today['summary'] : null,
            'weather_enabled' => $useWeather,
        ]);
    }
}
