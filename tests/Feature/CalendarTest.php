<?php

use App\Enums\EntryStatus;
use App\Mirror\OutfitController;
use App\Models\CalendarEntry;
use App\Models\ClothingItem;
use App\Models\Outfit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

// The outfit calendar: viewing a month, planning or logging an outfit, toggling worn,
// deleting, and keeping each user's calendar private.

uses(RefreshDatabase::class);

test('guests are redirected from calendar routes', function () {
    $this->get(route('calendar.index'))->assertRedirect();
    $this->post(route('calendar.store'))->assertRedirect();
});

test('authenticated user can view the calendar page with entries and recent logs', function () {
    $user = User::factory()->create();
    $item = ClothingItem::factory()->for($user)->create(['name' => 'Brown Sweater']);

    $loggedEntry = CalendarEntry::factory()->for($user)->create([
        'entry_date' => now()->subDay()->toDateString(),
        'name' => 'Uni first day',
        'status' => EntryStatus::Logged,
    ]);
    $loggedEntry->items()->attach($item->id, ['position' => 0]);

    $response = $this->actingAs($user)->get(route('calendar.index'));

    $response->assertOk()
        ->assertSee('Calendar')
        ->assertSee('Uni first day')
        ->assertSee('Brown Sweater');
});

test('user can plan an outfit for a date with default planned status', function () {
    $user = User::factory()->create();
    $items = ClothingItem::factory()->count(2)->for($user)->create();

    $response = $this->actingAs($user)->post(route('calendar.store'), [
        'entry_date' => '2026-10-06',
        'name' => 'Interview',
        'status' => EntryStatus::Planned->value,
        'item_ids' => $items->pluck('id')->all(),
    ]);

    $response->assertRedirect();

    $entry = CalendarEntry::where('user_id', $user->id)
        ->whereDate('entry_date', '2026-10-06')
        ->first();

    expect($entry)->not->toBeNull()
        ->and($entry->name)->toBe('Interview')
        ->and($entry->status)->toBe(EntryStatus::Planned)
        ->and($entry->items)->toHaveCount(2);
});

test('user can log an outfit directly as already worn when creating a calendar entry', function () {
    $user = User::factory()->create();
    $outfit = Outfit::factory()->for($user)->create(['name' => 'Autumn Layers']);
    $item = ClothingItem::factory()->for($user)->create();
    $outfit->items()->attach($item->id, [
        'x' => 10,
        'y' => 10,
        'width' => 50,
        'height' => 50,
        'z_index' => 1,
    ]);

    $response = $this->actingAs($user)->post(route('calendar.store'), [
        'entry_date' => '2026-10-05',
        'name' => 'Brunch',
        'status' => EntryStatus::Logged->value,
        'outfit_id' => $outfit->id,
    ]);

    $response->assertRedirect();

    $entry = CalendarEntry::where('user_id', $user->id)
        ->whereDate('entry_date', '2026-10-05')
        ->first();

    expect($entry)->not->toBeNull()
        ->and($entry->outfit_id)->toBe($outfit->id)
        ->and($entry->status)->toBe(EntryStatus::Logged)
        ->and($outfit->fresh()->isWorn())->toBeTrue();
});

test('user can toggle a calendar entry between not worn and worn', function () {
    $user = User::factory()->create();
    $entry = CalendarEntry::factory()->for($user)->create([
        'status' => EntryStatus::Planned,
    ]);

    // Toggle Planned -> Logged (Worn)
    $this->actingAs($user)
        ->patch(route('calendar.toggle-status', $entry))
        ->assertRedirect();

    expect($entry->fresh()->status)->toBe(EntryStatus::Logged);

    // Toggle Logged -> Planned (Not Worn)
    $this->actingAs($user)
        ->patch(route('calendar.toggle-status', $entry))
        ->assertRedirect();

    expect($entry->fresh()->status)->toBe(EntryStatus::Planned);
});

test('user cannot toggle or delete another users calendar entry', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $entry = CalendarEntry::factory()->for($owner)->create([
        'status' => EntryStatus::Planned,
    ]);

    $this->actingAs($otherUser)
        ->patch(route('calendar.toggle-status', $entry))
        ->assertForbidden();

    $this->actingAs($otherUser)
        ->delete(route('calendar.destroy', $entry))
        ->assertForbidden();

    expect($entry->fresh()->status)->toBe(EntryStatus::Planned);
});

test('user can remove a planned outfit from the calendar', function () {
    $user = User::factory()->create();
    $entry = CalendarEntry::factory()->for($user)->create();

    $this->actingAs($user)
        ->delete(route('calendar.destroy', $entry))
        ->assertRedirect();

    $this->assertDatabaseMissing('calendar_entries', ['id' => $entry->id]);
});

test('outfit isWorn reflects calendar status across Mirror saved outfits', function () {
    $user = User::factory()->create();
    $unwornOutfit = Outfit::factory()->for($user)->create(['name' => 'Date Night']);
    $wornOutfit = Outfit::factory()->for($user)->create(['name' => 'Everyday Casual']);

    // Planned entry does not mark outfit as worn
    CalendarEntry::factory()->for($user)->create([
        'outfit_id' => $unwornOutfit->id,
        'status' => EntryStatus::Planned,
    ]);

    // Logged entry marks outfit as worn
    CalendarEntry::factory()->for($user)->create([
        'outfit_id' => $wornOutfit->id,
        'status' => EntryStatus::Logged,
    ]);

    $saved = collect(OutfitController::savedFor($user))->keyBy('id');

    expect($saved[$unwornOutfit->id]['is_worn'])->toBeFalse()
        ->and($saved[$wornOutfit->id]['is_worn'])->toBeTrue();
});
