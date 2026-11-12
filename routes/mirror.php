<?php

use App\Mirror\MirrorController;
use App\Mirror\OutfitController;
use Illuminate\Support\Facades\Route;

/*
| Mirror page (VSEPG6-84, VSEPG6-85). Loaded from routes/web.php.
*/

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('mirror', [MirrorController::class, 'show'])->name('mirror');

    // Saved outfits (overlaps VSEPG6-86, HK).
    Route::post('mirror/outfits', [OutfitController::class, 'store'])
        ->middleware('throttle:30,1')->name('mirror.outfits.store');
    Route::delete('mirror/outfits/{outfit}', [OutfitController::class, 'destroy'])->name('mirror.outfits.destroy');

    // bg remover: a piece's photo with its background removed.
    Route::get('mirror/pieces/{clothingItem}/cutout', [MirrorController::class, 'cutout'])->name('mirror.cutout');
});
