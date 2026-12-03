<?php

namespace App\Mirror;

use App\Http\Controllers\Controller;
use App\Models\Outfit;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saved outfits for the Mirror page, stored in the app's database in the
 * existing outfits and outfit_items tables.
 *
 * Built on the Mirror side for now; overlaps VSEPG6-86 (HK), who may take it
 * over. Everything is sent and returned in the shared Sprint 2 format.
 */
class OutfitController extends Controller
{
    /**
     * Saves the canvas as a named outfit and returns it as JSON (201 Created).
     *
     * The outfit row and its piece placements are saved together in one transaction.
     */
    public function store(SaveOutfitRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var list<array{clothing_id: int|string, x: int|float|string, y: int|float|string, width: int|float|string, height: int|float|string, z_index: int|string}> $items */
        $items = $request->validated('items');

        $this->authorizePieces($user, $items);

        try {
            $outfit = DB::transaction(function () use ($request, $user, $items) {
                $outfit = $user->outfits()->create(['name' => trim($request->string('name'))]);
                $outfit->items()->sync($this->placements($items));

                return $outfit;
            });
        } catch (UniqueConstraintViolationException) {
            // Two saves with the same name at once: the database index catches the second.
            throw ValidationException::withMessages(['name' => 'You already have an outfit with this name.']);
        }

        return response()->json([
            'message' => __('Saved :name.', ['name' => $outfit->name]),
            'outfit' => self::present($outfit),
        ], 201);
    }

    /**
     * Deletes one of the user's saved outfits (204 No Content). Other users get a 403.
     */
    public function destroy(Request $request, Outfit $outfit): Response
    {
        abort_unless($outfit->user_id === $request->user()?->id, 403);

        $outfit->delete();

        return response()->noContent();
    }

    /**
     * The user's saved outfits, newest first, in the shared format plus an id.
     *
     * @return list<array{id: int, name: string, is_worn: bool, items: list<array{clothing_id: int, x: float, y: float, width: float, height: float, z_index: int}>}>
     */
    public static function savedFor(User $user): array
    {
        $outfits = $user->outfits()->latest()->latest('id')->get(['id', 'name']);

        return array_values($outfits->map(fn (Outfit $outfit) => self::present($outfit))->all());
    }

    /**
     * One saved outfit in the shared format, plus its id and whether it has been worn.
     *
     * @return array{id: int, name: string, is_worn: bool, items: list<array{clothing_id: int, x: float, y: float, width: float, height: float, z_index: int}>}
     */
    public static function present(Outfit $outfit): array
    {
        // Read straight from outfit_items: deleted pieces are already gone (cascade).
        $rows = DB::table('outfit_items')
            ->where('outfit_id', $outfit->id)
            ->orderBy('z_index')
            ->orderBy('id')
            ->get()
            ->map(fn (object $row) => [
                'clothing_id' => (int) $row->clothing_item_id,
                'x' => (float) $row->x,
                'y' => (float) $row->y,
                'width' => (float) $row->width,
                'height' => (float) $row->height,
                'z_index' => (int) $row->z_index,
            ])
            ->all();

        return [
            'id' => $outfit->id,
            'name' => $outfit->name,
            'is_worn' => $outfit->isWorn(),
            'items' => array_values($rows),
        ];
    }

    /**
     * Refuse the whole save if any piece is missing or someone else's.
     *
     * @param  list<array{clothing_id: int|string}>  $items
     */
    private function authorizePieces(User $user, array $items): void
    {
        $ids = array_map(fn (array $item) => (int) $item['clothing_id'], $items);

        $owned = $user->clothingItems()->whereKey($ids)->count();

        abort_if($owned !== count($ids), 403, __('You can only use pieces from your own closet.'));
    }

    /**
     * Turns the sent items into pivot rows keyed by piece id, rounded to 3 decimal places.
     *
     * @param  list<array{clothing_id: int|string, x: int|float|string, y: int|float|string, width: int|float|string, height: int|float|string, z_index: int|string}>  $items
     * @return array<int, array{x: float, y: float, width: float, height: float, z_index: int}>
     */
    private function placements(array $items): array
    {
        $placements = [];

        foreach ($items as $item) {
            $placements[(int) $item['clothing_id']] = [
                'x' => round((float) $item['x'], 3),
                'y' => round((float) $item['y'], 3),
                'width' => round((float) $item['width'], 3),
                'height' => round((float) $item['height'], 3),
                'z_index' => (int) $item['z_index'],
            ];
        }

        return $placements;
    }
}
