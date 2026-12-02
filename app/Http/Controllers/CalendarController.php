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

class CalendarController extends Controller
{
    public function index(Request $request, CalendarWeather $weather): View
    {
        $user = $request->user();
        $monthParam = $request->query('month', now()->format('Y-m'));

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

        $forecast = $weather->forecast($user);

        return view('calendar', [
            'forecast' => array_map(fn ($day) => $day['summary'], $forecast),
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

    public function toggleStatus(Request $request, CalendarEntry $calendarEntry): RedirectResponse
    {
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

    public function destroy(Request $request, CalendarEntry $calendarEntry): RedirectResponse
    {
        abort_if($calendarEntry->user_id !== $request->user()->id, 403);
        $calendarEntry->delete();

        return back()->with('status', 'Outfit removed.');
    }
}
