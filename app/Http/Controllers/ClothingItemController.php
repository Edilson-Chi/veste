<?php

namespace App\Http\Controllers;

use App\Enums\ClothingCategory;
use App\Http\Requests\StoreClothingItemRequest;
use App\Models\ClothingItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * The user's closet: listing, adding, editing, favouriting and deleting clothing pieces.
 */
class ClothingItemController extends Controller
{
    /**
     * Show the signed-in user's closet.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', Rule::enum(ClothingCategory::class)],
        ]);
        $search = trim($filters['search'] ?? '');
        $category = $filters['category'] ?? '';

        $query = $request->user()->clothingItems();
        // Starter pieces are hidden when the user turned them off in Preferences.
        if ($request->user()->settings?->show_starter_pieces === false) {
            $query->whereNull('starter_piece_id');
        }
        // Checked before the filters, so the page can tell "empty closet" apart from "no matches".
        $hasItems = $query->exists();
        if ($request->boolean('favourites')) {
            $query->where('is_favourite', true);
        }

        // Each word of the search must appear in the name, category or colour.
        foreach (preg_split('/\s+/', $search, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $term) {
            $query->where(function ($query) use ($term) {
                $query->whereLike('name', '%'.$term.'%')
                    ->orWhereLike('category', '%'.$term.'%')
                    ->orWhereLike('colour', '%'.$term.'%');
            });
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        return view('closet', [
            'items' => $query->latest()->get(),
            'categories' => ClothingCategory::cases(),
            'hasItems' => $hasItems,
            'search' => $search,
            'categoryFilter' => $category,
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

        // Each user's photos go in their own folder; rescue() turns a storage error into false.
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

    /**
     * Saves edits to a piece's name, colour and category from the closet's edit dialog.
     *
     * Returns JSON with the page to go to next; the success toast is kept in the
     * session so it shows after that page loads.
     */
    public function update(Request $request, ClothingItem $clothingItem): JsonResponse
    {
        Gate::authorize('update', $clothingItem);

        $details = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'colour' => ['required', 'string', 'max:40'],
            'category' => ['required', Rule::enum(ClothingCategory::class)],
        ]);

        $clothingItem->update($details);

        $request->session()->flash('toast', [
            'type' => 'success',
            'message' => __('Updated :name in your closet.', ['name' => $clothingItem->name]),
        ]);

        return response()->json(['redirect' => route('closet')]);
    }

    /**
     * Marks or unmarks a piece as a favourite (the heart icon in the closet).
     */
    public function favourite(Request $request, ClothingItem $clothingItem): RedirectResponse
    {
        Gate::authorize('update', $clothingItem);
        $clothingItem->update($request->validate(['is_favourite' => ['required', 'boolean']]));

        return back();
    }

    /**
     * Deletes a piece and its photo files.
     */
    public function destroy(ClothingItem $clothingItem): RedirectResponse
    {
        Gate::authorize('delete', $clothingItem);

        $name = $clothingItem->name;
        // Both the cropped image and the original photo, without empty or repeated paths.
        $paths = array_values(array_unique(array_filter([
            $clothingItem->image_path,
            $clothingItem->source_photo_path,
        ])));

        $clothingItem->delete();

        // The row is already gone, so a file that fails to delete does not stop the user.
        if ($paths !== []) {
            rescue(fn () => Storage::delete($paths));
        }

        return to_route('closet')
            ->with('toast', ['type' => 'success', 'message' => __('Deleted :name from your closet.', ['name' => $name])]);
    }

    /**
     * Sends the user back to the Add form, with their typed details kept and an error toast.
     */
    private function uploadFailed(): RedirectResponse
    {
        return to_route('clothing.create')
            ->withInput()
            ->with('toast', ['type' => 'error', 'message' => __("We couldn't save your photo. Please try again.")]);
    }
}
