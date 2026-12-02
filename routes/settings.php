<?php

use App\Http\Controllers\Settings\PreferencesController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('settings')->group(function () {
    Route::redirect('/', '/settings/profile');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('verified')->group(function () {
        Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        Route::view('security', 'settings.security')
            ->middleware('password.confirm')->name('security.edit');

        Route::put('password', [SecurityController::class, 'update'])
            ->middleware('throttle:6,1')->name('user-password.update');

        Route::get('preferences', [PreferencesController::class, 'edit'])->name('preferences.edit');
        Route::put('preferences', [PreferencesController::class, 'update'])->name('preferences.update');

        Route::view('appearance', 'settings.appearance')->name('appearance.edit');
    });
});
