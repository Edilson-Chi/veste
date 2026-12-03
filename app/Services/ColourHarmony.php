<?php

namespace App\Services;

/**
 * The colour rules behind outfit suggestions and "Surprise me": which colours
 * go together, and how well.
 */
class ColourHarmony
{
    private const NEUTRALS = [
        'black', 'white', 'grey', 'gray',
        'beige', 'cream', 'brown', 'navy',
    ];

    private const PAIRS = [
        'blue' => ['white', 'beige', 'brown'],
        'red' => ['black', 'white', 'navy'],
        'green' => ['white', 'beige', 'brown'],
        'pink' => ['white', 'grey', 'beige'],
        'yellow' => ['black', 'white', 'navy'],
    ];

    /** 3 for a match, 2 when a neutral is involved, 0 for a clash. */
    public function score(string $first, string $second): int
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

        if (in_array($second, self::PAIRS[$first] ?? [], true)
            || in_array($first, self::PAIRS[$second] ?? [], true)) {
            return 3;
        }

        return 0;
    }

    public function goTogether(string $first, string $second): bool
    {
        return $this->score($first, $second) > 0;
    }
}
