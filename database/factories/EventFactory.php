<?php

namespace Database\Factories;

use App\Enums\SyncStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fake calendar events for tests.
 *
 * @extends Factory<Event>
 */
class EventFactory extends Factory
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
            'title' => fake()->sentence(3),
            'starts_at' => fake()->dateTimeBetween('now', '+30 days'),
            'timezone' => 'UTC',
            'location' => fake()->city(),
            'sync_status' => SyncStatus::Local,
        ];
    }
}
