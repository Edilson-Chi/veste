<?php

namespace App\Http\Controllers;

use App\Enums\ClothingCategory;
use App\Models\Outfit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function favourite(Request $request, Outfit $outfit): RedirectResponse
    {
        abort_unless($outfit->user_id === $request->user()->id, 403);
        $outfit->update($request->validate(['is_favourite' => ['required', 'boolean']]));

        return to_route('profile.show', $request->boolean('favourites') ? ['favourites' => 1] : []);
    }

    public function show(Request $request): View
    {
        $user = $request->user();

        $piecesCount = $user->clothingItems()->count();
        $looksCount = $user->outfits()->count();

        $pieces = $user->clothingItems()
            ->latest()
            ->limit(9)
            ->get();

        // Count clothing items by colour.
        $colourCounts = $user->clothingItems()
            ->selectRaw('LOWER(TRIM(colour)) as colour_name')
            ->selectRaw('COUNT(*) as total')
            ->whereNotNull('colour')
            ->whereRaw("TRIM(colour) <> ''")
            ->groupByRaw('LOWER(TRIM(colour))')
            ->orderByDesc('total')
            ->orderBy('colour_name')
            ->pluck('total', 'colour_name');

        $topColour = $colourCounts->keys()->first();

        // Count clothing items by category.
        $categoryCounts = $user->clothingItems()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        // Find the most common category.
        $topCategoryValue = $categoryCounts
            ->sortDesc()
            ->keys()
            ->first();

        $topCategory = $topCategoryValue !== null
            ? ClothingCategory::tryFrom((string) $topCategoryValue)
            : null;

        // Prepare category statistics for the view.
        $categories = collect(ClothingCategory::cases())
            ->map(fn (ClothingCategory $category) => [
                'name' => ucfirst($category->value),
                'value' => $category->value,
                'count' => (int) $categoryCounts->get($category->value, 0),
            ]);

        return view('profile', [
            'user' => $user,
            'piecesCount' => $piecesCount,
            'looksCount' => $looksCount,
            'pieces' => $pieces,
            'outfits' => $user->outfits()->when($request->boolean('favourites'), fn ($query) => $query->where('is_favourite', true))
                ->with('items')->orderByDesc('is_favourite')->latest('id')->paginate(12)->withQueryString(),
            'topColour' => $topColour,
            'topCategory' => $topCategory,
            'categories' => $categories,
        ]);
    }
}
