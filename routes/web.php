<?php

use App\Models\ClothingItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->get('closet', function (Request $request) {
    $pieces = ClothingItem::query()
        ->where('user_id', $request->user()->id)
        ->with('starterPiece')
        ->latest()
        ->get()
        ->map(function (ClothingItem $item): array {
            $imagePath = $item->image_path ?? $item->starterPiece?->image_path;

            return [
                'name' => $item->name,
                'category' => $item->category->value,
                'colour' => $item->colour,
                'colour_hex' => preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) $item->colour_hex) === 1
                    ? $item->colour_hex
                    : '#d9c6b4',
                'image_url' => $imagePath !== null && Storage::disk('public')->exists($imagePath)
                    ? Storage::disk('public')->url($imagePath)
                    : null,
            ];
        });

    return view('closet', ['pieces' => $pieces]);
})->name('closet');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
