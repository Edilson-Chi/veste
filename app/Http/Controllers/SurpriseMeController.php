<?php

namespace App\Http\Controllers;

use App\Services\SurpriseOutfitPicker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Handles the "Surprise me" button on the Closet page.
 */
class SurpriseMeController extends Controller
{
    /**
     * Picks a random complete outfit and opens it on the Mirror canvas.
     *
     * If the closet is missing pieces needed for a full outfit, the user goes back to the
     * closet with a message explaining what to add.
     */
    public function __invoke(Request $request, SurpriseOutfitPicker $picker): RedirectResponse
    {
        $outfit = $picker->pick($request->user());

        // An empty result means the closet cannot make a complete outfit yet.
        if ($outfit === []) {
            return to_route('closet')->with('toast', [
                'type' => 'error',
                'message' => 'Add shoes and either a top with bottoms or a dress, so we can surprise you with a complete outfit.',
            ]);
        }

        // The Mirror reads ?suggestion=1,2,3 and places those piece ids on the canvas.
        return to_route('mirror', ['suggestion' => collect($outfit)->pluck('id')->implode(',')]);
    }
}
