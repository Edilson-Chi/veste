<?php

use App\Http\Controllers\Auth\AuthPageController;
use Illuminate\Support\Facades\Route;

// The landing page is the login page. Signed-in users are redirected to the
// Closet by the `guest` middleware (see redirectUsersTo in bootstrap/app.php).
Route::middleware('guest')->group(function () {
    Route::get('/', [AuthPageController::class, 'login'])->name('home');
    Route::get('signup', [AuthPageController::class, 'signup'])->name('signup');
});

// The sign up form links here. Replace the placeholder copy with the
// team's reviewed text before launch.
Route::view('terms', 'legal.terms')->name('terms');
Route::view('privacy', 'legal.privacy')->name('privacy');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('closet', 'closet')->name('closet');
});

require __DIR__.'/settings.php';
