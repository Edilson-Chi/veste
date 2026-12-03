<?php

use App\Enums\ClothingCategory;
use App\Models\ClothingItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// The Add page: uploading a JPG/PNG up to 10 MB, refusing other files, validation
// messages, storage and database failures, and private image access.

beforeEach(function () {
    Storage::fake();
});

function pieceDetails(array $overrides = []): array
{
    return [
        'image' => UploadedFile::fake()->image('shirt.jpg', 600, 800),
        'name' => 'Linen shirt',
        'colour' => 'Navy',
        'category' => ClothingCategory::Tops->value,
        ...$overrides,
    ];
}

test('guests cannot reach the Add page or upload', function () {
    $this->get(route('clothing.create'))->assertRedirect(route('login'));
    $this->post(route('clothing.store'), pieceDetails())->assertRedirect(route('login'));

    expect(ClothingItem::count())->toBe(0);
});

test('the Add page renders the upload form', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('clothing.create'))
        ->assertOk()
        ->assertViewIs('clothing.create')
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('accept="image/jpeg,image/png,.jpg,.jpeg,.png"', false)
        ->assertSee('x-data="uploadForm(', false);
});

test('a supported image is stored and saved to the user\'s closet', function (string $filename) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('clothing.store'), pieceDetails(['image' => UploadedFile::fake()->image($filename)]))
        ->assertRedirect(route('closet'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('toast', ['type' => 'success', 'message' => 'Added Linen shirt to your closet.']);

    $item = $user->clothingItems()->sole();

    expect($item->name)->toBe('Linen shirt')
        ->and($item->colour)->toBe('Navy')
        ->and($item->category)->toBe(ClothingCategory::Tops)
        ->and($item->image_path)->toStartWith("closets/{$user->id}/");

    Storage::assertExists($item->image_path);
})->with(['shirt.jpg', 'shirt.jpeg', 'shirt.png']);

test('an image of exactly 10 MB is accepted', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('clothing.store'), pieceDetails(['image' => UploadedFile::fake()->image('big.jpg')->size(10 * 1024)]))
        ->assertRedirect(route('closet'))
        ->assertSessionHasNoErrors();

    expect($user->clothingItems()->count())->toBe(1);
});

test('an image larger than 10 MB is refused with an understandable error', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('clothing.create'))
        ->post(route('clothing.store'), pieceDetails(['image' => UploadedFile::fake()->image('huge.jpg')->size(10 * 1024 + 1)]))
        ->assertRedirect(route('clothing.create'))
        ->assertSessionHasErrors(['image' => 'This photo is larger than 10 MB. Choose a smaller one.']);

    expect(ClothingItem::count())->toBe(0);
    expect(Storage::allFiles())->toBeEmpty();
});

test('unsupported file types are refused with an understandable error', function (UploadedFile $file) {
    $this->actingAs(User::factory()->create())
        ->from(route('clothing.create'))
        ->post(route('clothing.store'), pieceDetails(['image' => $file]))
        ->assertRedirect(route('clothing.create'))
        ->assertSessionHasErrors(['image' => 'This file type is not supported. Upload a JPG or PNG image.']);

    expect(ClothingItem::count())->toBe(0);
    expect(Storage::allFiles())->toBeEmpty();
})->with([
    'gif' => fn () => UploadedFile::fake()->image('animated.gif'),
    'webp' => fn () => UploadedFile::fake()->image('photo.webp'),
    'pdf' => fn () => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
    // A real (not fake) upload, so the type is read from the contents the way
    // it is in production, not guessed from the name.
    'text renamed to .jpg' => function () {
        $path = tempnam(sys_get_temp_dir(), 'veste');
        file_put_contents($path, 'not really an image');

        return new UploadedFile($path, 'shirt.jpg', 'image/jpeg', null, true);
    },
]);

test('a photo is required', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('clothing.store'), pieceDetails(['image' => null]))
        ->assertSessionHasErrors(['image' => 'Choose a photo of the piece to upload.']);
});

test('the clothing details are validated', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('clothing.store'), pieceDetails(['name' => '', 'colour' => '', 'category' => 'hats']))
        ->assertSessionHasErrors(['name', 'colour', 'category']);

    expect(ClothingItem::count())->toBe(0);
});

test('validation errors are shown on the form with the typed details kept', function () {
    $this->actingAs(User::factory()->create())
        ->followingRedirects()
        ->from(route('clothing.create'))
        ->post(route('clothing.store'), pieceDetails(['image' => UploadedFile::fake()->image('animated.gif')]))
        ->assertOk()
        ->assertSee('This file type is not supported. Upload a JPG or PNG image.')
        ->assertSee('value="Linen shirt"', false)
        ->assertSee('<option value="tops" selected', false);
});

test('a storage failure shows an error and lets the user try again', function () {
    $user = User::factory()->create();

    Storage::shouldReceive('putFile')->once()->andReturn(false);

    $this->actingAs($user)
        ->post(route('clothing.store'), pieceDetails())
        ->assertRedirect(route('clothing.create'))
        ->assertSessionHas('toast', ['type' => 'error', 'message' => "We couldn't save your photo. Please try again."])
        ->assertSessionHasInput('name', 'Linen shirt');

    expect(ClothingItem::count())->toBe(0);
});

test('a database failure removes the stored file and shows an error', function () {
    $user = User::factory()->create();

    ClothingItem::creating(fn () => throw new RuntimeException('Database unavailable'));

    $this->actingAs($user)
        ->post(route('clothing.store'), pieceDetails())
        ->assertRedirect(route('clothing.create'))
        ->assertSessionHas('toast.type', 'error');

    expect(ClothingItem::count())->toBe(0);
    expect(Storage::allFiles())->toBeEmpty();
});

test('the closet lists uploaded pieces', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('clothing.store'), pieceDetails());

    $item = $user->clothingItems()->sole();

    $this->get(route('closet'))
        ->assertOk()
        ->assertSee('1 piece')
        ->assertSee('Linen shirt')
        ->assertSee(route('clothing.image', $item), false);
});

test('owners can view their piece\'s image', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('clothing.store'), pieceDetails());

    $this->get(route('clothing.image', $user->clothingItems()->sole()))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');
});

test('users cannot view another user\'s images', function () {
    $owner = User::factory()->create();

    $this->actingAs($owner)->post(route('clothing.store'), pieceDetails());
    $item = $owner->clothingItems()->sole();

    $this->actingAs(User::factory()->create())
        ->get(route('clothing.image', $item))
        ->assertForbidden();
});
