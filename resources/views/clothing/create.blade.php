{{--
Add a piece from one photo (VSEPG6-82). The browser checks type and size
as soon as a file is picked so the user hears about a bad file before
waiting on an upload; the server checks again and has the final word.
--}}
@php
    $maxKilobytes = config('veste.upload_max_kilobytes');
    $imageError = $errors->first('image');
@endphp

<x-layouts.app title="Add">
    <div class="mx-auto max-w-xl">
        <h1 class="font-display text-5xl font-medium">Add a piece</h1>
        <p class="mt-2 font-body text-lg text-muted-foreground">Upload a JPG or PNG photo of
            {{ $maxKilobytes / 1024 }} MB or less, then tell us what it is.
        </p>

        <form method="POST" action="{{ route('clothing.store') }}" enctype="multipart/form-data" novalidate
            class="mt-10 grid gap-6"
            x-data="uploadForm({ maxBytes: {{ $maxKilobytes * 1024 }}, error: @js($imageError ?: null) })"
            x-on:submit="submit($event)" x-on:pageshow.window="busy = false">
            @csrf

            <div class="grid gap-1.5">
                <label for="image" class="font-label text-xs font-bold tracking-[0.2em] uppercase">Photo</label>

                {{-- The big clickable box: shows a preview once a valid photo is chosen. --}}
                <label for="image"
                    class="flex aspect-square w-full max-w-xs cursor-pointer items-center justify-center overflow-hidden rounded-md border border-dashed border-input bg-muted/40 hover:bg-accent/40"
                    x-bind:class="error && 'border-destructive'">
                    <img x-show="preview" x-bind:src="preview" alt="Preview of the chosen photo" x-cloak
                        class="size-full object-contain">
                    <span x-show="! preview" class="px-6 text-center font-body text-lg text-muted-foreground">Choose a
                        photo</span>
                </label>

                <input id="image" name="image" type="file" accept="image/jpeg,image/png,.jpg,.jpeg,.png" x-ref="file"
                    x-on:change="pick($event)" data-test="image-input" x-bind:aria-invalid="error ? 'true' : null" @if ($imageError) aria-invalid="true" @endif aria-describedby="image-message"
                    class="font-body text-base file:mr-4 file:rounded-md file:border file:border-foreground/60 file:bg-transparent file:px-4 file:py-2 file:font-label file:text-xs file:font-bold file:tracking-[0.2em] file:text-foreground file:uppercase hover:file:bg-accent">

                <p id="image-message" x-bind:role="error ? 'alert' : null" @if ($imageError) role="alert" @endif
                    x-bind:class="error ? 'text-destructive' : 'text-muted-foreground'"
                    class="font-body text-base {{ $imageError ? 'text-destructive' : 'text-muted-foreground' }}"
                    x-text="error || 'JPG or PNG, up to {{ $maxKilobytes / 1024 }} MB.'">
                    {{ $imageError ?: 'JPG or PNG, up to ' . $maxKilobytes / 1024 . ' MB.' }}
                </p>
            </div>

            {{-- The piece's details, checked again by StoreClothingItemRequest. --}}
            <x-field name="name" label="Name" autocomplete="off" hint="For example, Linen shirt." />

            <x-field name="colour" label="Colour" autocomplete="off" hint="The main colour, for example Navy." />

            @php($categoryError = $errors->first('category'))
            <div class="grid gap-1.5">
                <label for="category" class="font-label text-xs font-bold tracking-[0.2em] uppercase">Category</label>
                <select id="category" name="category" @if ($categoryError) aria-invalid="true"
                aria-describedby="category-error" @endif
                    class="h-12 w-full rounded-none border-0 border-b border-input bg-transparent px-0 font-body text-lg outline-none focus-visible:border-foreground focus-visible:bg-accent/40 aria-invalid:border-destructive">
                    <option value="" disabled @selected(!old('category'))>Choose a category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->value }}" @selected(old('category') === $category->value)>
                            {{ ucfirst($category->value) }}
                        </option>
                    @endforeach
                </select>
                @if ($categoryError)
                    <p id="category-error" role="alert" class="font-body text-base text-destructive">{{ $categoryError }}
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap gap-3">



                <x-button data-test="upload-button" x-bind:disabled="busy" class="min-w-44 whitespace-nowrap">
                    <span class="inline-block text-primary-foreground" x-text="busy ? 'Uploading…' : 'Add to closet'">
                        Add to closet
                    </span>
                </x-button>



                <a href="{{ route('closet') }}"
                    class="inline-flex h-12 items-center rounded-md px-4 font-label text-sm font-bold tracking-[0.2em] uppercase hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">Cancel</a>
            </div>
        </form>
    </div>
</x-layouts.app>