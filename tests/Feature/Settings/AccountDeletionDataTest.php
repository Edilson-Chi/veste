<?php

use App\Mirror\MirrorController;
use App\Models\CalendarEntry;
use App\Models\ClothingItem;
use App\Models\Event;
use App\Models\GoogleAccount;
use App\Models\Outfit;
use App\Models\StarterPiece;
use App\Models\User;
use App\Models\UserSettings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Database rules: deleting an account removes the user's data, default settings,
// case-insensitive outfit names, and one calendar entry per day.

test('deleting an account removes the closet, outfits, calendar and integrations but keeps the shared starter catalogue', function () {
    Storage::fake();
    $user = User::factory()->create(['avatar_path' => 'avatars/test.png']);
    $starter = StarterPiece::factory()->create();

    $top = ClothingItem::factory()->for($user)->create();
    $starterItem = ClothingItem::factory()->for($user)->create([
        'starter_piece_id' => $starter->id,
        'image_path' => null,
    ]);

    $privateFiles = [$top->image_path, MirrorController::cutoutPath($top), $user->avatar_path];
    foreach ([...$privateFiles, $starter->image_path] as $path) {
        Storage::put($path, 'test');
    }

    $outfit = Outfit::factory()->for($user)->create();
    $outfit->items()->attach($top->id, ['x' => 10, 'y' => 5, 'width' => 40, 'height' => 40, 'z_index' => 1]);

    $entry = CalendarEntry::factory()->for($user)->create(['outfit_id' => $outfit->id]);
    $entry->items()->attach($top->id);

    Event::factory()->for($user)->create(['outfit_id' => $outfit->id]);
    GoogleAccount::factory()->for($user)->create();

    $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    Storage::assertMissing($privateFiles);
    Storage::assertExists($starter->image_path);
    expect(User::count())->toBe(0)
        ->and(UserSettings::count())->toBe(0)
        ->and(ClothingItem::count())->toBe(0)
        ->and(Outfit::count())->toBe(0)
        ->and(CalendarEntry::count())->toBe(0)
        ->and(Event::count())->toBe(0)
        ->and(GoogleAccount::count())->toBe(0)
        ->and(DB::table('outfit_items')->count())->toBe(0)
        ->and(DB::table('calendar_entry_items')->count())->toBe(0)
        ->and(StarterPiece::whereKey($starter->id)->exists())->toBeTrue();
});

test('a new account always has default settings', function () {
    $user = User::factory()->create();

    expect($user->settings)->not->toBeNull()
        ->and($user->settings->show_starter_pieces)->toBeTrue()
        ->and($user->settings->planner_reminders)->toBeFalse();
});

test('a user cannot save two outfits whose names differ only by letter case', function () {
    $user = User::factory()->create();
    Outfit::factory()->for($user)->create(['name' => 'Uni Presentation Day']);

    // The savepoint keeps Postgres usable after the constraint violation.
    expect(fn () => DB::transaction(
        fn () => Outfit::factory()->for($user)->create(['name' => 'uni presentation day'])
    ))->toThrow(QueryException::class);

    $other = User::factory()->create();
    Outfit::factory()->for($other)->create(['name' => 'Uni Presentation Day']);

    expect(Outfit::count())->toBe(2);
});

test('only one calendar entry can exist per user per day', function () {
    $user = User::factory()->create();
    CalendarEntry::factory()->for($user)->create(['entry_date' => '2026-10-20']);

    expect(fn () => CalendarEntry::factory()->for($user)->create(['entry_date' => '2026-10-20']))
        ->toThrow(QueryException::class);
});
