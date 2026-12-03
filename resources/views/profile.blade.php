{{--
    Profile page: avatar, username, piece and look counts, pieces per category,
    style insights (top colour and category), saved outfits with a favourites
    filter, and a preview of the newest pieces. Data comes from ProfileController::show().
--}}
<x-layouts.app title="Profile">
    <div class="space-y-10">

        {{-- Profile heading --}}
        <section class="flex flex-col items-center gap-3 sm:flex-row sm:justify-center">
            {{-- This part is for the profile picture, Looks and Pieces --}}
            <div class="flex items-center sm:mr-5 md:mr-6 lg:mr-8">
                {{-- Initials avatar --}}
                @php
                    $initials = collect(explode(' ', trim($user->name)))
                        ->filter()
                        ->take(2)
                        ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                @endphp

                <div
                    class="inline-flex h-28 w-28 md:h-40 md:w-40 shrink-0 items-center justify-center rounded-full bg-primary font-display text-3xl text-primary-foreground">
                    {{ $initials ?: '?' }}
                </div>
            </div>

            <div class="w-full min-w-0 max-w-md break-words sm:w-auto lg:w-120">
                {{-- This is the @username displayed --}}
                <div>
                    <p class="mt-2 font-label text-xs uppercase tracking-[0.2em] text-muted-foreground">
                        {{ '@' . ($user->username ?: 'user' . $user->id) }}
                    </p>
                </div>

                <div class="flex">
                    <h2 class="font-display text-2xl lg:text-3xl">{{ $user->name }}</h2>

                    <div class="mx-3 shrink-0">
                        <a href="{{ route('profile.edit') }}" class="inline-flex mt-1.5 items-center justify-center">
                            <span class="material-symbols-outlined">
                                Edit
                            </span>
                        </a>
                    </div>

                    <a href="{{ route('profile.edit') }}" class="ml-auto pt-1.5" aria-label="Settings">
                        <span class="material-symbols-outlined">
                            settings
                        </span>
                    </a>
                </div>

                <div id="profile-looks-pieces" class="flex items-center gap-5 md:gap-16 lg:gap-16 text-center">
                    <div>
                        <p class="font-display mb-2 text-2xl md:text-3xl lg:text-4xl">{{ $looksCount }}</p>
                        <p class="font-label text-xs uppercase tracking-widest text-muted-foreground">
                            Looks
                        </p>
                    </div>

                    <div>
                        <p class="font-display mb-1 lg:mb-2 text-2xl md:text-3xl lg:text-4xl">{{ $piecesCount }}</p>
                        <p class="font-label text-xs uppercase tracking-widest text-muted-foreground">
                            Pieces
                        </p>
                    </div>
                </div>

                <div>
                    <p
                        class="overflow-y-auto mt-2 max-w-90 max-h-40 font-body text-sm md:text-lg lg:text-lg text-muted-foreground">
                        {!! nl2br(e($user->bio ?: 'Add a Bio...')) !!}
                    </p>
                </div>

            </div>
        </section>

        {{-- Clothing categories --}}
        <section>
            <div class="flex justify-star md:justify-center lg:justify-center overflow-x-auto gap-3">
                @foreach ($categories as $category)
                    <a href="{{ route('closet', ['category' => $category['value']]) }}"
                        class="w-27 md:w-40 lg:w-40 shrink-0 rounded-md border border-border p-0.5 md:p-2 lg:p-2 text-center transition-colors hover:bg-accent">
                        <p class="font-display text-xl lg:text-3xl">
                            {{ $category['count'] }}
                        </p>
                        <p class="mt-2 font-label text-xs uppercase tracking-widest">
                            {{ $category['name'] }}
                        </p>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Style insights --}}
        <section class="space-y-5">
            <h2 class="font-display text-3xl">Style Insights</h2>

            <div class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-md bg-[#806D59] p-6 text-center text-white">
                    <p class="font-display text-2xl">
                        {{ ucfirst($topColour ?? '—') }}
                    </p>
                    <p class="mt-2 font-label text-xs uppercase tracking-widest">
                        Most common colour
                    </p>
                </div>

                <div class="rounded-md bg-[#69766B] p-6 text-center text-white">
                    <p class="font-display text-2xl">
                        {{ $topCategory ? ucfirst($topCategory->value) : '—' }}
                    </p>
                    <p class="mt-2 font-label text-xs uppercase tracking-widest">
                        Top category
                    </p>
                </div>

                <div class="rounded-md bg-[#D1C09D] p-6 text-center text-[#29251E]">
                    <p class="font-display text-2xl">{{ $piecesCount }}</p>
                    <p class="mt-2 font-label text-xs uppercase tracking-widest">
                        Pieces owned
                    </p>
                </div>
            </div>
        </section>

        <section class="space-y-4">
            {{-- Saved outfits, favourites first; each can be expanded to list its pieces. --}}
            <h2 id="outfits" class="font-display text-3xl">My outfits</h2>
            <nav class="flex gap-4" aria-label="Outfit filters">
                <a class="{{ request()->boolean('favourites') ? 'underline' : 'font-bold' }}" href="{{ route('profile.show') }}#outfits">All outfits</a>
                <a class="{{ request()->boolean('favourites') ? 'font-bold' : 'underline' }}" href="{{ route('profile.show', ['favourites' => 1]) }}#outfits">Favourite outfits only</a>
            </nav>
            @forelse ($outfits as $outfit)
                <article class="rounded-md border border-border p-4">
                    <details>
                        <summary>{{ $outfit->name }}{{ $outfit->is_favourite ? ' · Favourite' : '' }}</summary>
                        <ul class="my-3">
                            @forelse ($outfit->items as $item)
                                <li>{{ $item->name }} · {{ ucfirst($item->category->value) }}</li>
                            @empty
                                <li>No pieces remaining in this outfit.</li>
                            @endforelse
                        </ul>
                    </details>
                    {{-- Favourite toggle: sends the opposite of the current value and keeps the filter. --}}
                    <form method="POST" action="{{ route('profile.favourite', ['outfit' => $outfit, 'favourites' => (int) request()->boolean('favourites')]) }}" class="mt-2">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_favourite" value="{{ $outfit->is_favourite ? 0 : 1 }}">
                        <button class="underline">{{ $outfit->is_favourite ? 'Remove from favourites' : 'Add to favourites' }}</button>
                    </form>
                </article>
            @empty
                @if (request()->boolean('favourites'))
                    <p>No favourite outfits yet. Mark an outfit under All outfits to see it here.</p>
                @else
                    <a class="underline" href="{{ route('mirror') }}">Create your first outfit in Mirror</a>
                @endif
            @endforelse
            {{ $outfits->links() }}
        </section>

        {{-- Wardrobe preview --}}
        <section class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-display text-3xl">My Wardrobe</h2>

                <a href="{{ route('closet') }}"
                    class="font-label text-xs uppercase tracking-widest underline underline-offset-4">
                    View Closet
                </a>
            </div>

            @if ($pieces->isEmpty())
                <div class="rounded-md border border-dashed border-border p-10 text-center">
                    <p class="font-display text-2xl">
                        Your wardrobe is waiting.
                    </p>
                    <p class="mt-2 text-muted-foreground">
                        Add your first piece to get started.
                    </p>
                    <a href="{{ route('clothing.create') }}" class="mt-5 inline-block underline underline-offset-4">
                        Add Clothing
                    </a>
                </div>
            @else
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                    @foreach ($pieces as $piece)
                        <div class="overflow-hidden rounded-md border border-border">
                            <div class="aspect-square bg-muted">
                                @if ($piece->image_path)
                                    <img src="{{ route('clothing.image', $piece) }}" alt="{{ $piece->name }}"
                                        class="h-full w-full object-contain" loading="lazy">
                                @else
                                    <div class="flex h-full items-center justify-center text-muted-foreground">
                                        No photo
                                    </div>
                                @endif
                            </div>

                            <div class="p-3">
                                <p class="font-display text-lg">
                                    {{ $piece->name }}
                                </p>
                                <p class="mt-1 font-label text-xs uppercase tracking-widest text-muted-foreground">
                                    {{ ucfirst($piece->category->value) }}
                                </p>
                            </div>
                        </div>
                    @endforeach

                    <a href="{{ route('clothing.create') }}"
                        class="flex min-h-48 flex-col items-center justify-center rounded-md border border-dashed border-border transition-colors hover:bg-accent">
                        <span class="font-display text-4xl">+</span>
                        <span class="mt-2 font-label text-xs uppercase tracking-widest">
                            Add Piece
                        </span>
                    </a>
                </div>
            @endif
        </section>

    </div>
</x-layouts.app>
