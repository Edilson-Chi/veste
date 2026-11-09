<?php

namespace App\Http\Controllers;

use App\Enums\ClothingCategory;
use App\Http\Requests\StoreClothingItemRequest;
use App\Models\ClothingItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ClothingItemController extends Controller
{
    /**
     * Show the signed-in user's closet.
     */
    public function index(Request $request): View
    {
        return view('closet', [
            'items' => $request->user()->clothingItems()->latest()->get(),
        ]);
    }

    /**
     * Show the Add page: upload one photo of a piece (VSEPG6-82).
     */
    public function create(): View
    {
        return view('clothing.create', [
            'categories' => ClothingCategory::cases(),
        ]);
    }

    /**
     * Store the photo, then add the piece to the user's closet.
     *
     * If either step fails the user goes back to the form with their details
     * kept and an error, so they can try again. A file whose row was never
     * saved is removed so nothing is left orphaned in storage.
     */
    public function store(StoreClothingItemRequest $request): RedirectResponse
    {
        $user = $request->user();

        $path = rescue(fn () => Storage::putFile("closets/{$user->id}", $request->file('image')), false);

        if (! $path) {
            return $this->uploadFailed();
        }

        try {
            $item = $user->clothingItems()->create([
                ...$request->safe()->only(['name', 'colour', 'category']),
                'image_path' => $path,
            ]);
        } catch (Throwable $e) {
            report($e);
            Storage::delete($path);

            return $this->uploadFailed();
        }

        return to_route('closet')
            ->with('toast', ['type' => 'success', 'message' => __('Added :name to your closet.', ['name' => $item->name])]);
    }

    /**
     * Stream a piece's image to its owner. Images sit on a private disk, so
     * this route (and its policy check) is the only way to read them.
     */
    public function image(ClothingItem $clothingItem): StreamedResponse
    {
        Gate::authorize('view', $clothingItem);

        abort_if($clothingItem->image_path === null || ! Storage::exists($clothingItem->image_path), 404);

        return Storage::response($clothingItem->image_path, headers: [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    private function uploadFailed(): RedirectResponse
    {
        return to_route('clothing.create')
            ->withInput()
            ->with('toast', ['type' => 'error', 'message' => __("We couldn't save your photo. Please try again.")]);
    }
}
