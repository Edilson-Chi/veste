<?php

namespace App\Mirror;

use App\Enums\ClothingCategory;
use App\Http\Controllers\Controller;
use App\Models\ClothingItem;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Mirror page (VSEPG6-84, VSEPG6-85): the signed-in user's clothing next to a
 * canvas where pieces are added, dragged, resized, layered and removed.
 *
 * All placement happens in the browser (public/js/mirror.js). Outfits are
 * saved in the shared Sprint 2 format through OutfitController, and photos
 * are shown with their background removed (bg remover, see cutout()).
 */
class MirrorController extends Controller
{
    /** bg remover: where cut-outs are kept, on the app's private disk. */
    public const CUTOUT_FOLDER = 'mirror-cutouts';

    /**
     * Shows the Mirror page with the user's pieces (sorted by category, then name) and saved outfits.
     *
     * With ?suggestion=1,2,3 (from Suggestions or Surprise me) those pieces start on the canvas.
     * If any of them no longer exists, the user goes back to Suggestions with a message.
     */
    public function show(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $categoryOrder = array_flip(array_map(
            fn (ClothingCategory $category) => $category->value,
            ClothingCategory::cases(),
        ));

        $pieces = $user->clothingItems()
            ->orderBy('name')
            ->get()
            ->sortBy(fn (ClothingItem $item) => $categoryOrder[$item->category->value])
            ->values()
            ->map(fn (ClothingItem $item) => $this->present($item));

        $suggestion = [];
        if ($request->has('suggestion')) {
            $ids = $request->query('suggestion');
            // Only 2 to 6 comma-separated numbers are accepted.
            if (is_string($ids) && preg_match('/^\d{1,19}(,\d{1,19}){1,5}$/D', $ids)) {
                $suggestion = array_map('intval', explode(',', $ids));
            }
            if (! $suggestion || count($suggestion) !== $pieces->whereIn('id', $suggestion)->count()) {
                return to_route('suggestions.index')->with('toast', ['type' => 'error', 'message' => 'Those pieces are no longer available together. Choose another suggestion.']);
            }
        }

        return view('mirror.show', [
            'suggestion' => $suggestion,
            'pieces' => $pieces,
            'outfits' => OutfitController::savedFor($user),
            'categories' => array_map(fn (ClothingCategory $category) => [
                'value' => $category->value,
                'label' => ucfirst($category->value),
            ], ClothingCategory::cases()),
        ]);
    }

    /**
     * bg remover: the piece's photo with its background removed.
     *
     * The upload itself is never changed. The cut-out is made the first time
     * it is asked for and kept, so later visits are instant. If the rembg
     * service is off or fails, this sends the original photo instead and
     * tries again next time.
     */
    public function cutout(ClothingItem $clothingItem, BackgroundRemover $remover): StreamedResponse|RedirectResponse
    {
        Gate::authorize('view', $clothingItem);

        abort_if($clothingItem->image_path === null || ! Storage::exists($clothingItem->image_path), 404);

        $cutout = self::cutoutPath($clothingItem);

        if (! Storage::exists($cutout)) {
            try {
                Storage::put($cutout, $remover->remove((string) Storage::get($clothingItem->image_path)));
            } catch (Throwable $error) {
                Log::warning('Mirror bg remover: showing the original photo.', [
                    'clothing_item' => $clothingItem->id,
                    'error' => $error->getMessage(),
                ]);

                return to_route('clothing.image', $clothingItem);
            }
        }

        return Storage::response($cutout, headers: [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * bg remover: one cut-out per photo. The name includes a fingerprint of
     * the photo's path, so a replaced photo gets a fresh cut-out.
     */
    public static function cutoutPath(ClothingItem $item): string
    {
        return self::CUTOUT_FOLDER.'/'.$item->id.'-'.sha1((string) $item->image_path).'.png';
    }

    /**
     * A piece in the shared Sprint 2 shape: id, name, category, colour and an
     * image URL. Not every piece has its own photo (starter pieces do not), so
     * the image may be null and the page then shows the piece's name.
     * Pieces with a photo point at their cut-out (bg remover).
     *
     * @return array{id: int, name: string, category: string, colour: string, image: string|null}
     */
    private function present(ClothingItem $item): array
    {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'category' => $item->category->value,
            'colour' => $item->colour,
            'image' => $item->image_path ? route('mirror.cutout', $item) : null,
        ];
    }
}
