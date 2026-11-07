<?php

namespace App\Http\Controllers;

use App\Http\Controllers\OutfitSuggestionController;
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
        OutfitSuggestionService $service
    ): JsonResponse {
        $suggestions = $service->suggest(auth()->id());

        return response()->json([
            'suggestions' => $suggestions,
        ]);
    }
}
