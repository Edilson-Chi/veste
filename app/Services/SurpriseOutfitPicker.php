<?php

namespace App\Services;

use App\Enums\ClothingCategory;
use App\Models\ClothingItem;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Picks a random outfit from one user's own closet for "Surprise me".
 *
 * A base (top and bottoms, or a dress) plus shoes when the user has them and a
 * jacket about half the time. Needs at least two pieces to count as an outfit.
 */
class SurpriseOutfitPicker
{
    /** @return list<ClothingItem> the chosen pieces, or an empty list when the closet is too small */
    public function pick(User $user): array
    {
        $byCategory = $user->clothingItems()->get()
            ->groupBy(fn (ClothingItem $item) => $item->category->value);

        $outfit = $this->base($byCategory);

        if ($shoes = $this->random($byCategory, ClothingCategory::Shoes)) {
            $outfit[] = $shoes;
        }

        if (random_int(0, 1) === 1 && $jacket = $this->random($byCategory, ClothingCategory::Outerwear)) {
            $outfit[] = $jacket;
        }

        return count($outfit) >= 2 ? $outfit : [];
    }

    /**
     * @param  Collection<string, Collection<int, ClothingItem>>  $byCategory
     * @return list<ClothingItem>
     */
    private function base(Collection $byCategory): array
    {
        $top = $this->random($byCategory, ClothingCategory::Tops);
        $bottom = $this->random($byCategory, ClothingCategory::Bottoms);
        $dress = $this->random($byCategory, ClothingCategory::Dresses);

        $bases = array_values(array_filter([
            $top && $bottom ? [$top, $bottom] : null,
            $dress ? [$dress] : null,
        ]));

        return $bases ? $bases[array_rand($bases)] : [];
    }

    /** @param  Collection<string, Collection<int, ClothingItem>>  $byCategory */
    private function random(Collection $byCategory, ClothingCategory $category): ?ClothingItem
    {
        return $byCategory->get($category->value)?->random();
    }
}
