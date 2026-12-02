<?php

use App\Http\Controllers\Settings\GoogleCalendarController;
use App\Http\Controllers\Settings\PreferencesController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('settings')->group(function () {
    Route::redirect('/', '/settings/profile');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('forecast-cities', [ProfileController::class, 'cities'])->middleware('throttle:90,1')->name('forecast.cities');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('verified')->group(function () {
        Route::delete('profile', [ProfileController::class, 'destroy'])->middleware('throttle:6,1')->name('profile.destroy');

        Route::view('security', 'settings.security')->name('security.edit');

        Route::put('password', [SecurityController::class, 'update'])
            ->middleware('throttle:6,1')->name('user-password.update');

        Route::view('google-calendar', 'settings.google-calendar')->name('google.edit');
        Route::post('google-calendar', [GoogleCalendarController::class, 'connect'])->name('google.connect');
        Route::get('google-calendar/callback', [GoogleCalendarController::class, 'callback'])->name('google.callback');
        Route::delete('google-calendar', [GoogleCalendarController::class, 'disconnect'])->name('google.disconnect');

        Route::get('preferences', [PreferencesController::class, 'edit'])->name('preferences.edit');
        Route::put('preferences', [PreferencesController::class, 'update'])->name('preferences.update');

        Route::view('appearance', 'settings.appearance')->name('appearance.edit');
    });
});
