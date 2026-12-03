<?php

namespace App\Services;

use App\Enums\ClothingCategory;
use App\Models\ClothingItem;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Picks a random outfit from one user's own closet for "Surprise me".
 *
 * A complete look: a base (top and bottoms, or a dress), shoes, and a jacket
 * about half the time. Colours must go together, falling back to the least
 * clashing outfit found when nothing matches. Returns an empty list when the
 * closet cannot make a complete look.
 */
class SurpriseOutfitPicker
{
    /** How many random outfits are tried before settling for the least clashing one. */
    private const ATTEMPTS = 200;

    public function __construct(private ColourHarmony $harmony) {}

    /** @return list<ClothingItem> the chosen pieces, or an empty list when the closet is too small */
    public function pick(User $user): array
    {
        $byCategory = $user->clothingItems()->get()
            ->toBase()
            ->groupBy(fn (ClothingItem $item) => $item->category->value);

        $best = [];
        $bestClashes = PHP_INT_MAX;

        // Random outfits are tried until one has no clashes, keeping the best so far.
        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            $outfit = $this->randomOutfit($byCategory);

            // No outfit possible at all: the closet is missing shoes or a base.
            if ($outfit === []) {
                return [];
            }

            $clashes = $this->clashes($outfit);

            if ($clashes < $bestClashes) {
                [$best, $bestClashes] = [$outfit, $clashes];
            }

            if ($clashes === 0) {
                break;
            }
        }

        return $best;
    }

    /**
     * Builds one random outfit: a base (top and bottoms, or a dress), shoes and sometimes a jacket.
     *
     * @param  Collection<array-key, Collection<int, ClothingItem>>  $byCategory
     * @return list<ClothingItem>
     */
    private function randomOutfit(Collection $byCategory): array
    {
        $shoes = $this->random($byCategory, ClothingCategory::Shoes);
        $top = $this->random($byCategory, ClothingCategory::Tops);
        $bottom = $this->random($byCategory, ClothingCategory::Bottoms);
        $dress = $this->random($byCategory, ClothingCategory::Dresses);

        // The possible bases this closet can make right now.
        $bases = array_values(array_filter([
            $top && $bottom ? [$top, $bottom] : null,
            $dress ? [$dress] : null,
        ]));

        if (! $shoes || ! $bases) {
            return [];
        }

        $outfit = [...$bases[array_rand($bases)], $shoes];

        // A jacket is added about half the time, when the closet has one.
        if (random_int(0, 1) === 1 && $jacket = $this->random($byCategory, ClothingCategory::Outerwear)) {
            $outfit[] = $jacket;
        }

        return $outfit;
    }

    /**
     * Counts the pairs of pieces in the outfit whose colours clash.
     *
     * @param  list<ClothingItem>  $outfit
     */
    private function clashes(array $outfit): int
    {
        $clashes = 0;

        foreach ($outfit as $i => $first) {
            foreach (array_slice($outfit, $i + 1) as $second) {
                $clashes += $this->harmony->goTogether($first->colour, $second->colour) ? 0 : 1;
            }
        }

        return $clashes;
    }

    /**
     * Returns a random piece from one category, or null if the closet has none.
     *
     * @param  Collection<array-key, Collection<int, ClothingItem>>  $byCategory
     */
    private function random(Collection $byCategory, ClothingCategory $category): ?ClothingItem
    {
        return $byCategory->get($category->value)?->random();
    }
}
