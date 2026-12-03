<?php

use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ClothingItemController;
use App\Http\Controllers\OutfitSuggestionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SurpriseMeController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthenticatedSessionController::class, 'create'])->name('home');
    Route::view('signup', 'auth.signup')->name('signup');
});

Route::view('terms', 'legal.terms')->name('terms');
Route::view('privacy', 'legal.privacy')->name('privacy');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('closet', [ClothingItemController::class, 'index'])->name('closet');
    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('calendar', [CalendarController::class, 'store'])->name('calendar.store');
    Route::delete('calendar/{calendarEntry}', [CalendarController::class, 'destroy'])->name('calendar.destroy');
    Route::patch('calendar/{calendarEntry}/toggle-status', [CalendarController::class, 'toggleStatus'])
        ->name('calendar.toggle-status');
    Route::patch('closet/items/{clothingItem}', [ClothingItemController::class, 'update'])->name('clothing.update');
    Route::patch('closet/items/{clothingItem}/favourite', [ClothingItemController::class, 'favourite'])->name('clothing.favourite');
    Route::delete('closet/items/{clothingItem}', [ClothingItemController::class, 'destroy'])->name('clothing.destroy');
    Route::get('closet/items/{clothingItem}/image', [ClothingItemController::class, 'image'])->name('clothing.image');

    Route::get('add', [ClothingItemController::class, 'create'])->name('clothing.create');
    Route::post('add', [ClothingItemController::class, 'store'])
        ->middleware('throttle:30,1')->name('clothing.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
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
require __DIR__.'/settings.php';
require __DIR__.'/mirror.php';
