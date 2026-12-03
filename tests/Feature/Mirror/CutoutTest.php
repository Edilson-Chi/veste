<?php

// bg remover: the Mirror cut-out route (MirrorController::cutout).

use App\Mirror\MirrorController;
use App\Models\ClothingItem;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

const CUTOUT_PNG = "\x89PNG\r\n\x1a\ncut-out";

/** A piece whose photo is stored on the fake disk. */
// bg remover route: access rules, missing photos, making and keeping cut-outs, and falling back to the original.

function pieceWithPhoto(?User $owner = null): ClothingItem
{
    $owner ??= User::factory()->create();
    Storage::put("closets/{$owner->id}/photo.jpg", 'original-photo');

    return ClothingItem::factory()->for($owner)->create(['image_path' => "closets/{$owner->id}/photo.jpg"]);
}

beforeEach(function () {
    Storage::fake();
});

test('guests are sent to log in', function () {
    $this->get(route('mirror.cutout', pieceWithPhoto()))->assertRedirect(route('login'));
});

test('cutout refuses another user\'s piece', function () {
    Http::fake();

    $this->actingAs(User::factory()->create())
        ->get(route('mirror.cutout', pieceWithPhoto()))
        ->assertForbidden();

    Http::assertNothingSent();
});

test('cutout is not found when the piece has no photo', function () {
    $user = User::factory()->create();
    $item = ClothingItem::factory()->for($user)->create(['image_path' => null]);

    $this->actingAs($user)->get(route('mirror.cutout', $item))->assertNotFound();
});

test('cutout is not found when the photo file is missing', function () {
    $user = User::factory()->create();
    $item = ClothingItem::factory()->for($user)->create(['image_path' => 'closets/gone.jpg']);

    $this->actingAs($user)->get(route('mirror.cutout', $item))->assertNotFound();
});

test('cutout sends the original photo to rembg and returns the cut-out', function () {
    Http::fake(['*/remove' => Http::response(CUTOUT_PNG)]);
    $item = pieceWithPhoto();

    $response = $this->actingAs($item->user)->get(route('mirror.cutout', $item));

    $response->assertOk()->assertHeader('Content-Type', 'image/png');
    expect($response->streamedContent())->toBe(CUTOUT_PNG);
    Http::assertSent(fn (Request $request) => $request->body() === 'original-photo');
});

test('cutout keeps the cut-out and leaves the upload unchanged', function () {
    Http::fake(['*/remove' => Http::response(CUTOUT_PNG)]);
    $item = pieceWithPhoto();

    $this->actingAs($item->user)->get(route('mirror.cutout', $item))->assertOk();

    Storage::assertExists(MirrorController::cutoutPath($item));
    expect(Storage::get(MirrorController::cutoutPath($item)))->toBe(CUTOUT_PNG)
        ->and(Storage::get($item->image_path))->toBe('original-photo')
        ->and($item->fresh()->image_path)->toBe($item->image_path);
});

test('cutout makes each cut-out only once', function () {
    Http::fake(['*/remove' => Http::response(CUTOUT_PNG)]);
    $item = pieceWithPhoto();

    $this->actingAs($item->user)->get(route('mirror.cutout', $item))->assertOk();
    $this->actingAs($item->user)->get(route('mirror.cutout', $item))->assertOk();

    Http::assertSentCount(1);
});

test('cutout shows the original photo when rembg is off, and tries again next time', function () {
    Http::fake(['*' => fn () => throw new ConnectionException('refused')]);
    $item = pieceWithPhoto();

    $this->actingAs($item->user)
        ->get(route('mirror.cutout', $item))
        ->assertRedirect(route('clothing.image', $item));

    Storage::assertMissing(MirrorController::cutoutPath($item));
});

test('cutout shows the original photo when rembg replies with something else', function () {
    Http::fake(['*' => Http::response('<html>oops</html>')]);
    $item = pieceWithPhoto();

    $this->actingAs($item->user)
        ->get(route('mirror.cutout', $item))
        ->assertRedirect(route('clothing.image', $item));

    Storage::assertMissing(MirrorController::cutoutPath($item));
});

test('cutoutPath gives a replaced photo a fresh cut-out', function () {
    $item = pieceWithPhoto();
    $first = MirrorController::cutoutPath($item);

    $item->image_path = 'closets/new-photo.jpg';

    expect(MirrorController::cutoutPath($item))->not->toBe($first)
        ->and($first)->toStartWith('mirror-cutouts/'.$item->id.'-')
        ->and($first)->toEndWith('.png');
});
