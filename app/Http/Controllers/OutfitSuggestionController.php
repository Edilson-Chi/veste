<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CalendarWeather;
use App\Services\OutfitSuggestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OutfitSuggestionController extends Controller
{
    public function __construct(
        private OutfitSuggestionService $service,
        private CalendarWeather $weather,
    ) {}

    public function index(Request $request): View
    {
        return view('suggestions', $this->results($request->user()));
    }

    public function generate(Request $request): JsonResponse
    {
        return response()->json($this->results($request->user()));
    }

    /** @return array<string, mixed> */
    private function results(User $user): array
    {
        $useWeather = $user->settings->weather_matched_suggestions ?? true;
        $forecast = $useWeather ? $this->weather->forecast($user) : [];
        $today = $forecast ? reset($forecast) : null;

        return [
            'suggestions' => $this->service->suggest($user->id, weather: $today),
            'forecast' => $today ? $user->location_label.' · '.$today['summary'] : null,
            'weather_enabled' => $useWeather,
        ];
    }
}
