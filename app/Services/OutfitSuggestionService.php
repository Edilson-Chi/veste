<?php

namespace App\Services;

use App\Enums\ClothingCategory;
use App\Models\ClothingItem;
use App\Models\UserSettings;

class OutfitSuggestionService
{
    private const NEUTRALS = [
        'black', 'white', 'grey', 'gray',
        'beige', 'cream', 'brown', 'navy',
    ];

    private const COLOUR_PAIRS = [
        'blue' => ['white', 'beige', 'brown'],
        'red' => ['black', 'white', 'navy'],
        'green' => ['white', 'beige', 'brown'],
        'pink' => ['white', 'grey', 'beige'],
        'yellow' => ['black', 'white', 'navy'],
    ];

    /**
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

        $matchColours = UserSettings::where('user_id', $userId)->value('colour_matched_suggestions') ?? true;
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
                $score += $this->colourScore(
                    $items[$i]->colour,
                    $items[$j]->colour
                );
            }
        }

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

    private function colourScore(string $first, string $second): int
    {
        $first = strtolower(trim($first));
        $second = strtolower(trim($second));

        if ($first === $second) {
            return 3;
        }

        if (in_array($first, self::NEUTRALS, true)
            || in_array($second, self::NEUTRALS, true)) {
            return 2;
        }

        if (in_array($second, self::COLOUR_PAIRS[$first] ?? [], true)
            || in_array($first, self::COLOUR_PAIRS[$second] ?? [], true)) {
            return 3;
        }

        return 0;
    }
}
