{{--
    Edit dialog for one closet piece (name, colour, category), opened from its card.
    The clothingEditor component (resources/js/app.js) saves it without reloading,
    shows errors under each field, and closes when the backdrop is clicked.
--}}
@props(['item', 'categories'])

<dialog x-ref="dialog" aria-labelledby="edit-title-{{ $item->id }}"
    x-on:click="if ($event.target === $el) $el.close()"
    class="fixed inset-0 m-auto max-h-[90svh] w-[calc(100%-2rem)] max-w-3xl overflow-y-auto rounded-lg border border-border bg-card p-0 text-card-foreground shadow-xl backdrop:bg-black/60">
    <div class="flex items-center justify-between border-b border-border px-5 py-4">
        <h2 id="edit-title-{{ $item->id }}" class="font-display text-3xl">Edit piece</h2>
        <button type="button" x-on:click="$refs.dialog.close()" aria-label="Close editor"
            class="inline-flex size-11 items-center justify-center rounded-md hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring">
            <span aria-hidden="true" class="text-2xl">&times;</span>
        </button>
    </div>
    <div class="grid gap-6 p-5 sm:grid-cols-2">
        @if ($item->image_path)
            <img src="{{ route('clothing.image', $item) }}" alt="{{ $item->name }}" loading="lazy"
                class="aspect-square w-full rounded-md bg-muted/40 object-contain">
        @else
            <div class="flex aspect-square items-center justify-center rounded-md bg-muted/40 font-body text-muted-foreground">No photo</div>
        @endif
        <div>
            <form id="edit-piece-{{ $item->id }}" x-ref="editForm" method="POST"
                action="{{ route('clothing.update', $item) }}" x-on:submit.prevent="save()" class="grid gap-5">
                @csrf
                @foreach (['name' => 'Name', 'colour' => 'Colour'] as $field => $label)
                    <div class="grid gap-1.5">
                        <label for="edit-{{ $field }}-{{ $item->id }}" class="font-label text-xs font-bold tracking-[0.2em] uppercase">{{ $label }}</label>
                        <input id="edit-{{ $field }}-{{ $item->id }}" name="{{ $field }}" value="{{ $item->{$field} }}"
                            required maxlength="{{ $field === 'name' ? 120 : 40 }}" autocomplete="off"
                            x-bind:aria-invalid="errors.{{ $field }} ? 'true' : null"
                            aria-describedby="edit-{{ $field }}-error-{{ $item->id }}"
                            class="h-12 w-full border-0 border-b border-input bg-transparent px-0 font-body text-lg outline-none focus-visible:border-foreground aria-invalid:border-destructive">
                        <p id="edit-{{ $field }}-error-{{ $item->id }}" x-show="errors.{{ $field }}" x-text="errors.{{ $field }}?.[0]"
                            role="alert" class="font-body text-sm text-destructive"></p>
                    </div>
                @endforeach
                <div class="grid gap-1.5">
                    <label for="edit-category-{{ $item->id }}" class="font-label text-xs font-bold tracking-[0.2em] uppercase">Category</label>
                    <select id="edit-category-{{ $item->id }}" name="category" required
                        x-bind:aria-invalid="errors.category ? 'true' : null" aria-describedby="edit-category-error-{{ $item->id }}"
                        class="h-12 w-full border-0 border-b border-input bg-transparent px-0 font-body text-lg outline-none focus-visible:border-foreground aria-invalid:border-destructive">
                        @foreach ($categories as $category)
                            <option value="{{ $category->value }}" @selected($item->category === $category)>{{ ucfirst($category->value) }}</option>
                        @endforeach
                    </select>
                    <p id="edit-category-error-{{ $item->id }}" x-show="errors.category" x-text="errors.category?.[0]"
                        role="alert" class="font-body text-sm text-destructive"></p>
                </div>
                <p x-show="message" x-text="message" role="alert" class="font-body text-sm text-destructive"></p>
            </form>
            <div class="mt-6 flex items-center justify-end gap-3 border-t border-border pt-4">
                {{-- Delete button, with a confirmation prompt first. --}}
                <form method="POST" action="{{ route('clothing.destroy', $item) }}"
                    onsubmit="return window.confirm('Delete this piece from your closet? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" x-bind:disabled="busy" aria-label="Delete {{ $item->name }}" title="Delete piece"
                        class="inline-flex size-12 items-center justify-center rounded-md text-destructive hover:bg-destructive/10 focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50">
                        <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18M9 6V4h6v2M5 6l1 14h12l1-14M10 10v6M14 10v6" />
                        </svg>
                    </button>
                </form>
                <button type="submit" form="edit-piece-{{ $item->id }}" x-bind:disabled="busy" x-bind:aria-busy="busy"
                    aria-label="Save changes" title="Save changes"
                    class="inline-flex size-12 items-center justify-center rounded-md bg-primary text-primary-foreground hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50">
                    <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m5 12 4 4L19 6" />
                    </svg>
                </button>
            </div>
        </div>
    </div>
</dialog>
