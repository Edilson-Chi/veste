<?php

namespace App\Services;

use App\Enums\ClothingCategory;
use App\Models\ClothingItem;
use App\Models\UserSettings;

/**
 * Builds outfit suggestions from every combination of a user's own pieces.
 *
 * Each combination is scored by how well its colours go together, then sorted so
 * weather-suitable layers come first when a forecast is given.
 */
class OutfitSuggestionService
{
    public function __construct(private ColourHarmony $harmony) {}

    /**
     * Returns the best outfits for a user, up to $limit, as plain arrays for the page and JSON.
     *
     * @param  array{temperature: int, wet: bool, summary: string}|null  $weather
     * @return list<array{
     *     score: int,
     *     items: list<array{
     *     id: int,
     *     name: string,
     *         category: string,
     *         colour: string
     *     }>
     * }>
     */
    public function suggest(int $userId, int $limit = 5, ?array $weather = null): array
    {
        $items = ClothingItem::query()
            ->where('user_id', $userId)
            ->get()
            ->groupBy(fn ($item) => $item->category->value);

        $tops = $items->get(ClothingCategory::Tops->value, collect());
        $bottoms = $items->get(ClothingCategory::Bottoms->value, collect());
        $dresses = $items->get(ClothingCategory::Dresses->value, collect());
        $shoes = $items->get(ClothingCategory::Shoes->value, collect());
        $outerwear = $items->get(ClothingCategory::Outerwear->value, collect());

        $suggestions = [];

        // Top + bottoms, on their own, with each pair of shoes, and with each jacket.
        foreach ($tops as $top) {
            foreach ($bottoms as $bottom) {
                $this->addSuggestion($suggestions, [$top, $bottom]);

                foreach ($shoes as $shoe) {
                    $this->addSuggestion($suggestions, [$top, $bottom, $shoe]);
                }

                foreach ($outerwear as $jacket) {
                    $this->addSuggestion($suggestions, [$top, $bottom, $jacket]);
                }
            }
        }

        // Dress + shoes, plus a jacket when it is cold (under 15°C) or wet.
        foreach ($dresses as $dress) {
            foreach ($shoes as $shoe) {
                $this->addSuggestion($suggestions, [$dress, $shoe]);
                if ($weather && ($weather['temperature'] < 15 || $weather['wet'])) {
                    foreach ($outerwear as $jacket) {
                        $this->addSuggestion($suggestions, [$dress, $shoe, $jacket]);
                    }
                }
            }
        }

        // Colour matching is on unless the user turned it off in Preferences.
        $matchColours = UserSettings::where('user_id', $userId)->value('colour_matched_suggestions') ?? true;
        // Outfits with a jacket move up on cold or wet days and down on warm days (22°C+).
        $layerWeight = 0;
        if ($weather !== null) {
            $layerWeight = match (true) {
                $weather['wet'], $weather['temperature'] < 15 => 1,
                $weather['temperature'] >= 22 => -1,
                default => 0,
            };
        }
        foreach ($suggestions as &$suggestion) {
            $hasLayer = in_array(ClothingCategory::Outerwear->value, array_column($suggestion['items'], 'category'), true);
            $suggestion['weather_priority'] = $hasLayer ? $layerWeight : 0;
        }
        unset($suggestion);
        // Sorted by weather first, then colour score, then a fixed tie-breaker so the order is stable.
        usort(
            $suggestions,
            fn ($a, $b) => ($b['weather_priority'] <=> $a['weather_priority'])
                ?: ($matchColours ? $b['score'] <=> $a['score'] : 0)
                ?: strcmp($a['key'], $b['key'])
        );

        return array_map(
            fn ($suggestion) => [
                'score' => $suggestion['score'],
                'items' => $suggestion['items'],
            ],
            array_slice($suggestions, 0, max(0, $limit))
        );
    }

    /**
     * Scores one combination of pieces by colour and adds it to the list.
     *
     * @param array<int, array{
     *     key: string,
     *     score: int,
     *     items: list<array{
     *         id: int,
     *         name: string,
     *         category: string,
     *         colour: string
     *     }>
     * }> $suggestions
     * @param  list<ClothingItem>  $items
     */
    private function addSuggestion(array &$suggestions, array $items): void
    {
        $score = 0;

        for ($i = 0; $i < count($items); $i++) {
            for ($j = $i + 1; $j < count($items); $j++) {
                $score += $this->harmony->score(
                    $items[$i]->colour,
                    $items[$j]->colour
                );
            }
        }

        // The sorted piece ids form a key used as the final tie-breaker.
        $ids = array_map(fn ($item) => $item->id, $items);
        sort($ids);

        $suggestions[] = [
            'key' => implode('-', $ids),
            'score' => $score,

            'items' => array_map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'category' => $item->category->value,
                'colour' => $item->colour,
                'image_url' => $item->image_path
                    ? route('clothing.image', $item)
                    : null,
            ], $items),

        ];
    }
}
