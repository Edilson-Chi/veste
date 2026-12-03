<?php

namespace App\Http\Controllers;

use App\Enums\ClothingCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SurpriseMeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $byCategory = $request->user()->clothingItems()->get()
            ->groupBy(fn ($item) => $item->category->value);

        $pick = fn (ClothingCategory $category) => $byCategory->get($category->value)?->random();

        $top = $pick(ClothingCategory::Tops);
        $bottom = $pick(ClothingCategory::Bottoms);
        $dress = $pick(ClothingCategory::Dresses);

        $bases = array_filter([
            $top && $bottom ? [$top, $bottom] : null,
            $dress ? [$dress] : null,
        ]);

        $outfit = $bases ? $bases[array_rand($bases)] : [];

        if ($shoes = $pick(ClothingCategory::Shoes)) {
            $outfit[] = $shoes;
        }

        if (random_int(0, 1) === 1 && $jacket = $pick(ClothingCategory::Outerwear)) {
            $outfit[] = $jacket;
        }

        if (count($outfit) < 2) {
            return to_route('closet')->with('toast', [
                'type' => 'error',
                'message' => 'Add a top and bottoms, or a dress and shoes, so we can surprise you.',
            ]);
        }

        return to_route('mirror', ['suggestion' => collect($outfit)->pluck('id')->implode(',')]);
    }
}
