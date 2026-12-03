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

        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            $outfit = $this->randomOutfit($byCategory);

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
     * @param  Collection<array-key, Collection<int, ClothingItem>>  $byCategory
     * @return list<ClothingItem>
     */
    private function randomOutfit(Collection $byCategory): array
    {
        $shoes = $this->random($byCategory, ClothingCategory::Shoes);
        $top = $this->random($byCategory, ClothingCategory::Tops);
        $bottom = $this->random($byCategory, ClothingCategory::Bottoms);
        $dress = $this->random($byCategory, ClothingCategory::Dresses);

        $bases = array_values(array_filter([
            $top && $bottom ? [$top, $bottom] : null,
            $dress ? [$dress] : null,
        ]));

        if (! $shoes || ! $bases) {
            return [];
        }

        $outfit = [...$bases[array_rand($bases)], $shoes];

        if (random_int(0, 1) === 1 && $jacket = $this->random($byCategory, ClothingCategory::Outerwear)) {
            $outfit[] = $jacket;
        }

        return $outfit;
    }

    /** @param  list<ClothingItem>  $outfit */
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

    /** @param  Collection<array-key, Collection<int, ClothingItem>>  $byCategory */
    private function random(Collection $byCategory, ClothingCategory $category): ?ClothingItem
    {
        return $byCategory->get($category->value)?->random();
    }
}
