<?php

use App\Http\Controllers\OutfitSuggestionController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthenticatedSessionController::class, 'create'])->name('home');
    Route::view('signup', 'auth.signup')->name('signup');
});

Route::view('terms', 'legal.terms')->name('terms');
Route::view('privacy', 'legal.privacy')->name('privacy');

Route::view('closet', 'closet')->middleware(['auth', 'verified'])->name('closet');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/suggestions', [
        OutfitSuggestionController::class, 'index',
    ])->name('suggestions.index');

    Route::get('/suggestions/generate', [
        OutfitSuggestionController::class, 'generate',
    ])->name('suggestions.generate');
});
require __DIR__.'/settings.php';
