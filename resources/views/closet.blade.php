{{--
    Closet page: the user's pieces as a grid, with All/Favourites tabs, search and a
    category filter. Each card opens the edit dialog, toggles the favourite heart
    or deletes the piece. Data comes from ClothingItemController::index().
--}}
<x-layouts.app title="Closet">
    {{-- Heading with the user's first name, piece count and the Surprise me button. --}}
    <div class="flex flex-col items-center gap-3 text-center">
        <h1 class="font-display text-5xl font-medium">{{ str(auth()->user()->name)->trim()->before(' ') }}'s Closet</h1>
        <p class="font-label text-xs tracking-[0.2em] text-muted-foreground uppercase">
            {{ trans_choice(':count piece|:count pieces', $items->count()) }}</p>
        <a href="{{ route('surprise') }}"
            class="mt-2 inline-flex h-11 items-center gap-2 rounded-full border border-foreground px-6 font-label text-xs tracking-[0.2em] uppercase hover:bg-foreground hover:text-background focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
            <span aria-hidden="true">✦</span> Surprise me</a>
    </div>

    {{-- The current search and category are kept when switching between All and Favourites. --}}
    @php
        $onlyFavourites = request()->boolean('favourites');
        $filters = array_filter(['search' => $search, 'category' => $categoryFilter], fn ($value) => $value !== '');
    @endphp
    <nav aria-label="Closet collections" class="mx-auto mt-8 flex w-fit gap-6 border-b border-border">
        <a href="{{ route('closet', $filters) }}" @if (!$onlyFavourites) aria-current="page" @endif
            class="border-b-2 border-transparent px-1 py-2 aria-[current=page]:border-foreground aria-[current=page]:font-semibold">All pieces</a>
        <a href="{{ route('closet', $filters + ['favourites' => 1]) }}" @if ($onlyFavourites) aria-current="page" @endif
            class="border-b-2 border-transparent px-1 py-2 aria-[current=page]:border-foreground aria-[current=page]:font-semibold"><span aria-hidden="true">♡</span> Favourites</a>
    </nav>

    {{-- Search box and category filter; choosing a category submits the form straight away. --}}
    <form method="GET" action="{{ route('closet') }}" class="mx-auto mt-4 flex max-w-2xl items-center gap-4"
        role="search" aria-label="Search your closet">
        <div class="flex min-w-0 flex-1 items-center border-b border-input focus-within:border-foreground">
            <label for="search" class="sr-only">Find pieces by name, type or colour</label>
            <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Find a piece…"
                maxlength="255" class="h-12 w-full min-w-0 border-0 bg-transparent font-body text-lg outline-none">
            <button type="submit" aria-label="Search closet"
                class="inline-flex size-12 shrink-0 items-center justify-center rounded-md text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
                <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="1.5" stroke-linecap="round">
                    <circle cx="10.5" cy="10.5" r="6.5" />
                    <path d="m16 16 4 4" />
                </svg>
            </button>
        </div>
        <div class="relative shrink-0">
            <label for="category" class="sr-only">Category</label>
            <select id="category" name="category" onchange="this.form.requestSubmit()"
                class="h-12 w-32 appearance-none border-0 bg-transparent pr-6 pl-1 font-body text-base outline-none focus-visible:ring-2 focus-visible:ring-ring">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->value }}" @selected($categoryFilter === $category->value)>{{ ucfirst($category->value) }}
                    </option>
                @endforeach
            </select>
            <svg aria-hidden="true"
                class="pointer-events-none absolute top-1/2 right-0 size-4 -translate-y-1/2 text-muted-foreground"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                stroke-linejoin="round">
                <path d="m6 9 6 6 6-6" />
            </svg>
        </div>
        <div class="flex size-8 shrink-0 items-center justify-center">
            @if ($search !== '' || $categoryFilter !== '')
                <a href="{{ route('closet', $onlyFavourites ? ['favourites' => 1] : []) }}" aria-label="Clear search and filters" title="Clear search and filters"
                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-md text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
                    <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.5" stroke-linecap="round">
                        <path d="m6 6 12 12M6 18 18 6" />
                    </svg>
                </a>
            @endif
        </div>
        @if ($onlyFavourites)
            <input type="hidden" name="favourites" value="1">
        @endif
    </form>

    {{-- Three states: an empty closet, no pieces matching the filters, or the grid of pieces. --}}
    @if (!$hasItems)
        <div class="mx-auto mt-6 flex max-w-xl flex-col items-center gap-3 text-center">
            <p class="font-body text-2xl">Your closet is empty</p>
            <p class="font-body text-lg text-muted-foreground">Add your first pieces to start building outfits.</p>
            <a href="{{ route('clothing.create') }}"
                class="mt-4 inline-flex h-12 items-center justify-center rounded-md bg-primary px-6 font-label text-sm font-bold tracking-[0.2em] text-primary-foreground uppercase hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none">Add
                a piece</a>
        </div>
    @elseif ($items->isEmpty())
        <div class="mx-auto mt-10 max-w-xl text-center">
            <p class="font-body text-2xl">No matching pieces</p>
            <p class="mt-3 font-body text-lg text-muted-foreground">Try another search or clear your filters to see all
                your pieces.</p>
        </div>
    @else
        <ul class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($items as $item)
                <li class="closet-item flex flex-col overflow-hidden rounded-md border border-border bg-card"
                    x-data="clothingEditor" style="--item-delay: {{ min($loop->index, 8) * 35 }}ms">
                    @if ($item->image_path)
                        <button type="button" x-on:click="open()" aria-label="Edit {{ $item->name }}"
                            class="block w-full cursor-pointer focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ring">
                            <img src="{{ route('clothing.image', $item) }}" alt="{{ $item->name }}" loading="lazy"
                                class="aspect-square w-full bg-muted/40 object-contain">
                        </button>
                    @endif
                    <div class="relative mt-auto px-3 py-2 pr-14">
                        <button type="button" x-on:click="open()"
                            class="font-body text-lg text-left hover:underline">{{ $item->name }}</button>
                        <p class="font-label text-xs tracking-[0.2em] text-muted-foreground uppercase">
                            {{ $item->colour }} · {{ $item->category->value }}</p>
                        {{-- Heart button: sends the opposite of the current favourite value. --}}
                        <form method="POST" action="{{ route('clothing.favourite', $item) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_favourite" value="{{ $item->is_favourite ? 0 : 1 }}">
                            <button type="submit" aria-label="Favourite {{ $item->name }}"
                                aria-pressed="{{ $item->is_favourite ? 'true' : 'false' }}"
                                class="inline-flex size-11 items-center justify-center rounded-md hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">
                                <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24"
                                    fill="{{ $item->is_favourite ? 'currentColor' : 'none' }}"
                                    stroke="currentColor" stroke-width="1.5" stroke-linejoin="round">
                                    <path d="M12 21 3.8 13a5.4 5.4 0 0 1 7.6-7.7l.6.6.6-.6a5.4 5.4 0 0 1 7.6 7.7Z" />
                                </svg>
                            </button>
                        </form>
                        {{-- Delete button, with a confirmation prompt first. --}}
                        <form method="POST" action="{{ route('clothing.destroy', $item) }}"
                            class="absolute right-2 bottom-2"
                            onsubmit="return window.confirm('Delete this piece from your closet? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="Delete {{ $item->name }}"
                                title="Delete {{ $item->name }}"
                                class="inline-flex size-10 items-center justify-center rounded-md text-muted-foreground hover:bg-destructive/10 hover:text-destructive focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
                                <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M3 6h18M9 6V4h6v2M5 6l1 14h12l1-14M10 10v6M14 10v6" />
                                </svg>
                            </button>
                        </form>
                    </div>
                    {{-- The edit dialog for this piece (hidden until opened). --}}
                    <x-clothing-editor :item="$item" :categories="$categories" />
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.app>
