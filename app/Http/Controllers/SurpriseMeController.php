<?php

namespace App\Http\Controllers;

use App\Services\SurpriseOutfitPicker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SurpriseMeController extends Controller
{
    public function __invoke(Request $request, SurpriseOutfitPicker $picker): RedirectResponse
    {
        $outfit = $picker->pick($request->user());

        if ($outfit === []) {
            return to_route('closet')->with('toast', [
                'type' => 'error',
                'message' => 'Add shoes and either a top with bottoms or a dress, so we can surprise you with a complete outfit.',
            ]);
        }

        return to_route('mirror', ['suggestion' => collect($outfit)->pluck('id')->implode(',')]);
    }
}
