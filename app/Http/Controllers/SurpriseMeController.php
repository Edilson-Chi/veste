<?php

namespace App\Http\Controllers;

use App\Enums\ClothingCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SurpriseMeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $items = $request->user()->clothingItems();

        $top = (clone $items)->where('category', ClothingCategory::Tops)->first();
        $bottom = (clone $items)->where('category', ClothingCategory::Bottoms)->first();

        return to_route('mirror', ['suggestion' => $top->id.','.$bottom->id]);
    }
}
