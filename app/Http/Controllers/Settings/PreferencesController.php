<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The Preferences settings page: on/off switches for privacy, suggestions and reminders.
 */
class PreferencesController extends Controller
{
    /** Each setting's column name and the label shown beside its switch. */
    private const OPTIONS = [
        'is_private' => 'Private profile',
        'show_starter_pieces' => 'Show starter pieces in my closet',
        'weather_matched_suggestions' => 'Use my city’s forecast for outfit suggestions',
        'colour_matched_suggestions' => 'Prioritise colour-matched suggestions',
        'outfit_of_the_day_reminder' => 'Outfit of the day reminders',
        'planner_reminders' => 'Planner reminders',
    ];

    /**
     * Shows the preferences form with the user's current choices.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('settings.preferences', [
            'options' => self::OPTIONS,
            // is_private lives on the users table; the rest live on user_settings.
            'values' => ['is_private' => $user->is_private] + $user->settings()->firstOrNew([])->toArray(),
        ]);
    }

    /**
     * Saves the preferences.
     */
    public function update(Request $request): RedirectResponse
    {
        // Every switch must be sent as true/false.
        $rules = array_fill_keys(array_keys(self::OPTIONS), ['required', 'boolean']);
        // Weather matching was added later, so older forms may leave it out.
        $rules['weather_matched_suggestions'] = ['sometimes', 'boolean'];
        $values = $request->validate($rules);
        $user = $request->user();
        // Both tables are saved together so a failure never leaves half the settings saved.
        DB::transaction(function () use ($user, $values) {
            $user->update(['is_private' => $values['is_private']]);
            unset($values['is_private']);
            $user->settings()->updateOrCreate([], $values);
        });

        return to_route('preferences.edit')->with('toast', ['type' => 'success', 'message' => 'Preferences saved.']);
    }
}
