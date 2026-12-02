<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PreferencesController extends Controller
{
    private const OPTIONS = [
        'is_private' => 'Private profile',
        'show_starter_pieces' => 'Show starter pieces in my closet',
        'weather_matched_suggestions' => 'Use my city’s forecast for outfit suggestions',
        'colour_matched_suggestions' => 'Prioritise colour-matched suggestions',
        'outfit_of_the_day_reminder' => 'Outfit of the day reminders',
        'planner_reminders' => 'Planner reminders',
    ];

    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('settings.preferences', [
            'options' => self::OPTIONS,
            'values' => ['is_private' => $user->is_private] + $user->settings()->firstOrNew([])->toArray(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = array_fill_keys(array_keys(self::OPTIONS), ['required', 'boolean']);
        $rules['weather_matched_suggestions'] = ['sometimes', 'boolean'];
        $values = $request->validate($rules);
        $user = $request->user();
        DB::transaction(function () use ($user, $values) {
            $user->update(['is_private' => $values['is_private']]);
            unset($values['is_private']);
            $user->settings()->updateOrCreate([], $values);
        });

        return to_route('preferences.edit')->with('toast', ['type' => 'success', 'message' => 'Preferences saved.']);
    }
}
