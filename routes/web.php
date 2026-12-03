<?php

use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ClothingItemController;
use App\Http\Controllers\OutfitSuggestionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SurpriseMeController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

/*
| Web routes: every page and form action in Veste.
| Login, sign-up, password reset and email verification routes come from Fortify.
*/

// Pages for visitors who are not signed in. Signed-in users are sent to Closet.
Route::middleware('guest')->group(function () {
    // The home page is the login page.
    Route::get('/', [AuthenticatedSessionController::class, 'create'])->name('home');
    Route::view('signup', 'auth.signup')->name('signup');
});

// Legal pages, open to everyone.
Route::view('terms', 'legal.terms')->name('terms');
Route::view('privacy', 'legal.privacy')->name('privacy');

Route::middleware(['auth', 'verified'])->group(function () {
    // Closet and calendar, for signed-in (and, when required, verified) users.
    Route::get('closet', [ClothingItemController::class, 'index'])->name('closet');
    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('calendar', [CalendarController::class, 'store'])->name('calendar.store');
    Route::delete('calendar/{calendarEntry}', [CalendarController::class, 'destroy'])->name('calendar.destroy');
    Route::patch('calendar/{calendarEntry}/toggle-status', [CalendarController::class, 'toggleStatus'])
        ->name('calendar.toggle-status');
    // Editing, favouriting, deleting and viewing the photo of one closet piece.
    Route::patch('closet/items/{clothingItem}', [ClothingItemController::class, 'update'])->name('clothing.update');
    Route::patch('closet/items/{clothingItem}/favourite', [ClothingItemController::class, 'favourite'])->name('clothing.favourite');
    Route::delete('closet/items/{clothingItem}', [ClothingItemController::class, 'destroy'])->name('clothing.destroy');
    Route::get('closet/items/{clothingItem}/image', [ClothingItemController::class, 'image'])->name('clothing.image');

    // The Add page; uploads are limited to 30 a minute per user.
    Route::get('add', [ClothingItemController::class, 'create'])->name('clothing.create');
    Route::post('add', [ClothingItemController::class, 'store'])
        ->middleware('throttle:30,1')->name('clothing.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // Outfit suggestions, Surprise me and the profile page.
    Route::get('/suggestions', [
        OutfitSuggestionController::class,
        'index',
    ])->name('suggestions.index');

    Route::get('/suggestions/generate', [
        OutfitSuggestionController::class,
        'generate',
    ])->name('suggestions.generate');

    Route::get('surprise', SurpriseMeController::class)->name('surprise');

    Route::patch('profile/outfits/{outfit}/favourite', [ProfileController::class, 'favourite'])->name('profile.favourite');
    Route::get('profile', [ProfileController::class, 'show'])
        ->name('profile.show');
});

// Settings pages and the Mirror page are defined in their own files.
require __DIR__.'/settings.php';
require __DIR__.'/mirror.php';
