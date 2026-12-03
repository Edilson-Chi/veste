<?php

namespace Database\Factories;

use App\Enums\ClothingCategory;
use App\Models\StarterPiece;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fake starter pieces for tests.
 *
 * @extends Factory<StarterPiece>
 */
class StarterPieceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'colour' => fake()->safeColorName(),
            'colour_hex' => fake()->hexColor(),
            'category' => fake()->randomElement(ClothingCategory::cases()),
            'image_path' => 'starter/'.fake()->unique()->slug(2).'.png',
            'sort_order' => 0,
        ];
    }
}
