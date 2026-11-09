<?php

namespace App\Http\Controllers;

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
        $user = auth()->user();

        if ($user === null) {
            abort(401);
        }

        $suggestions = $service->suggest((int) $user->getAuthIdentifier());

        return response()->json([
            'suggestions' => $suggestions,
        ]);
    }
}
