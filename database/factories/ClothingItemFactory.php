<?php

namespace Database\Factories;

use App\Enums\ClothingCategory;
use App\Models\ClothingItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fake closet pieces for tests.
 *
 * @extends Factory<ClothingItem>
 */
class ClothingItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(3, true),
            'colour' => fake()->safeColorName(),
            'colour_hex' => fake()->hexColor(),
            'category' => fake()->randomElement(ClothingCategory::cases()),
            'image_path' => 'closets/'.fake()->uuid().'.png',
        ];
    }

    /**
     * Place the item in a given category.
     */
    public function inCategory(ClothingCategory $category): static
    {
        return $this->state(fn (array $attributes) => ['category' => $category]);
    }
}
