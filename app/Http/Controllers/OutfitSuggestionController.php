<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CalendarWeather;
use App\Services\OutfitSuggestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Shows outfit suggestions built from the user's own closet (Mirror → Suggestions tab).
 */
class OutfitSuggestionController extends Controller
{
    public function __construct(
        private OutfitSuggestionService $service,
        private CalendarWeather $weather,
    ) {}

    /**
     * Shows the suggestions page.
     */
    public function index(Request $request): View
    {
        return view('suggestions', $this->results($request->user()));
    }

    /**
     * Returns the same suggestions as JSON (GET /suggestions/generate), for scripts and tests.
     */
    public function generate(Request $request): JsonResponse
    {
        return response()->json($this->results($request->user()));
    }

    /**
     * Builds the suggestions, matched to today's forecast when the user allows it.
     *
     * @return array<string, mixed>
     */
    private function results(User $user): array
    {
        // Weather matching is on unless the user turned it off in Preferences.
        $useWeather = $user->settings->weather_matched_suggestions ?? true;
        $forecast = $useWeather ? $this->weather->forecast($user) : [];
        // The forecast is keyed by date, earliest first, so the first day is today.
        $today = $forecast ? reset($forecast) : null;

        return [
            'suggestions' => $this->service->suggest($user->id, weather: $today),
            'forecast' => $today ? $user->location_label.' · '.$today['summary'] : null,
            'weather_enabled' => $useWeather,
        ];
    }
}
