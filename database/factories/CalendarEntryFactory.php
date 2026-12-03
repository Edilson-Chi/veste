<?php

namespace Database\Factories;

use App\Enums\EntryStatus;
use App\Models\CalendarEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fake calendar entries for tests.
 *
 * @extends Factory<CalendarEntry>
 */
class CalendarEntryFactory extends Factory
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
            'outfit_id' => null,
            'entry_date' => fake()->unique()->dateTimeBetween('-60 days', '+60 days')->format('Y-m-d'),
            'status' => EntryStatus::Planned,
            'name' => fake()->words(3, true),
        ];
    }

    /**
     * Indicate that the outfit was worn rather than planned.
     */
    public function logged(): static
    {
        return $this->state(fn (array $attributes) => ['status' => EntryStatus::Logged]);
    }
}
