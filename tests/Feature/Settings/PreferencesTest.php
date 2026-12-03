<?php

use App\Models\User;

// Saving and reopening the privacy and preference switches.

test('privacy and preferences can be changed and reopened', function () {
    $user = User::factory()->create();
    $values = ['is_private' => 1, 'show_starter_pieces' => 0, 'colour_matched_suggestions' => 0, 'weather_matched_suggestions' => 0, 'outfit_of_the_day_reminder' => 0, 'planner_reminders' => 1];
    $this->actingAs($user)->put(route('preferences.update'), $values)->assertRedirect(route('preferences.edit'));
    $this->get(route('preferences.edit'))->assertOk()->assertViewHas('values', function ($saved) use ($values) {
        foreach ($values as $key => $value) {
            expect($saved[$key])->toBe((bool) $value);
        }

        return true;
    });
});
