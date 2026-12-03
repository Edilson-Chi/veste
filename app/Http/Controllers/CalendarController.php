<?php

namespace App\Http\Controllers;

use App\Enums\EntryStatus;
use App\Models\CalendarEntry;
use App\Models\ClothingItem;
use App\Models\Event;
use App\Models\Outfit;
use App\Services\CalendarWeather;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The outfit calendar (Mirror → Calendar tab): plan outfits for days and log what was worn.
 */
class CalendarController extends Controller
{
    /**
     * Shows one month of the calendar with its outfits, events and forecast.
     *
     * The month comes from ?month=YYYY-MM and defaults to the current month.
     */
    public function index(Request $request, CalendarWeather $weather): View
    {
        $user = $request->user();
        $monthParam = $request->query('month', now()->format('Y-m'));

        // A badly formed ?month= falls back to this month instead of erroring.
        try {
            $currentDate = Carbon::createFromFormat('!Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable) {
            $currentDate = now()->startOfMonth();
        }

        // Load calendar entries for the visible month
        $entries = CalendarEntry::with(['items', 'outfit.items'])
            ->where('user_id', $user->id)
            ->whereYear('entry_date', $currentDate->year)
            ->whereMonth('entry_date', $currentDate->month)
            ->get()
            ->keyBy(fn (CalendarEntry $entry) => $entry->entry_date->format('Y-m-d'));

        // Recent logged outfits
        $recentLogs = CalendarEntry::with('items')
            ->where('user_id', $user->id)
            ->where('status', EntryStatus::Logged)
            ->latest('entry_date')
            ->take(5)
            ->get();

        // User's saved outfits from Mirror & individual closet items for the planner
        $outfits = Outfit::with('items')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $clothingItems = ClothingItem::where('user_id', $user->id)
            ->latest()
            ->get();

        // Any synced Google Calendar events in this month
        $events = Event::where('user_id', $user->id)
            ->whereYear('starts_at', $currentDate->year)
            ->whereMonth('starts_at', $currentDate->month)
            ->get()
            ->groupBy(fn (Event $event) => $event->starts_at->format('Y-m-d'));

        $hasGoogleConnected = $user->googleAccount()->exists();

        // Daily forecast for the user's city; empty if no city is set or the service is down.
        $forecast = $weather->forecast($user);

        return view('calendar', [
            // The page only needs each day's short summary, e.g. "High 4°C · Rain".
            'forecast' => array_map(fn ($day) => $day['summary'], $forecast),
            // The forecast's first day, in the city's own timezone.
            'forecastToday' => array_key_first($forecast) ?? now()->toDateString(),
            'currentDate' => $currentDate,
            'entries' => $entries,
            'recentLogs' => $recentLogs,
            'outfits' => $outfits,
            'clothingItems' => $clothingItems,
            'events' => $events,
            'hasGoogleConnected' => $hasGoogleConnected,
        ]);
    }

    /**
     * Switches an entry between "planned" and "worn".
     */
    public function toggleStatus(Request $request, CalendarEntry $calendarEntry): RedirectResponse
    {
        // Only the owner may change their own calendar.
        abort_if($calendarEntry->user_id !== $request->user()->id, 403);

        $newStatus = $calendarEntry->status === EntryStatus::Logged
            ? EntryStatus::Planned
            : EntryStatus::Logged;

        $calendarEntry->update(['status' => $newStatus]);

        $message = $newStatus === EntryStatus::Logged
            ? 'Outfit marked as worn.'
            : 'Outfit marked as not worn.';

        return back()->with('status', $message);
    }

    /**
     * Plans or logs an outfit for a date.
     *
     * The outfit is either a saved Mirror outfit or a hand-picked list of pieces.
     * Each user has at most one entry per date, so saving again replaces it.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'name' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::enum(EntryStatus::class)],
            'outfit_id' => ['nullable', 'exists:outfits,id'],
            'item_ids' => ['nullable', 'array'],
            'item_ids.*' => ['exists:clothing_items,id'],
        ]);

        $user = $request->user();

        // Determine item IDs from either a selected Mirror Outfit or individual pieces
        // Both lookups are limited to this user, so another user's ids are ignored.
        $itemIds = [];
        if (! empty($validated['outfit_id'])) {
            $outfit = Outfit::with('items')
                ->where('user_id', $user->id)
                ->whereKey($validated['outfit_id'])
                ->firstOrFail();
            $itemIds = $outfit->items->pluck('id')->all();
        } elseif (! empty($validated['item_ids'])) {
            $itemIds = ClothingItem::where('user_id', $user->id)
                ->whereIn('id', $validated['item_ids'])
                ->pluck('id')
                ->all();
        }

        abort_if(empty($itemIds), 422, 'Select an outfit or at least one clothing item.');

        // One entry per user per date: an existing entry is updated, otherwise one is created.
        $entry = CalendarEntry::updateOrCreate(
            [
                'user_id' => $user->id,
                'entry_date' => $validated['entry_date'],
            ],
            [
                'outfit_id' => $validated['outfit_id'] ?? null,
                'name' => ($validated['name'] ?? null) ?: 'Planned Outfit',
                'status' => EntryStatus::from(
                    $validated['status'] ?? EntryStatus::Planned->value
                ),
            ]
        );

        // Sync pivot table with position ordering as defined in CalendarEntry::items()
        $syncData = [];
        foreach (array_values($itemIds) as $index => $id) {
            $syncData[$id] = ['position' => $index];
        }
        $entry->items()->sync($syncData);

        return back()->with(
            'status',
            $entry->status === EntryStatus::Logged
            ? 'Outfit logged.'
            : 'Outfit planned.'
        );
    }

    /**
     * Removes an outfit from the calendar. The outfit and pieces themselves are kept.
     */
    public function destroy(Request $request, CalendarEntry $calendarEntry): RedirectResponse
    {
        abort_if($calendarEntry->user_id !== $request->user()->id, 403);
        $calendarEntry->delete();

        return back()->with('status', 'Outfit removed.');
    }
}
