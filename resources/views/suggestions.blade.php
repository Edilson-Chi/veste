{{--
    Outfit suggestions page (Mirror → Suggestions): combinations built from the
    user's closet, with today's forecast when a city is set. Each card's
    "Try in Mirror" link opens those pieces on the Mirror canvas.
    Data comes from OutfitSuggestionController.
--}}
<x-layouts.app title="Outfit Suggestions">
    <header class="mx-auto max-w-3xl space-y-3 text-center">
        <h1 class="font-display text-5xl font-medium">Outfit suggestions</h1>
        <x-mirror-navigation />
        {{-- Today's forecast, or a note when the city is set but the forecast could not be loaded. --}}
        @if ($forecast)
            <p>{{ $forecast }} <a class="text-sm underline" href="https://open-meteo.com/">Open-Meteo</a></p>
        @elseif ($weather_enabled && auth()->user()->location_label)
            <p>Forecast unavailable for {{ auth()->user()->location_label }}. Suggestions use your wardrobe.</p>
        @endif
        <nav class="flex flex-wrap justify-center gap-4 text-sm underline" aria-label="Suggestion settings">
            <a href="{{ route('preferences.edit') }}">Suggestion preferences</a>
            @if ($weather_enabled)
                <a href="{{ route('profile.edit') }}">{{ auth()->user()->location_label ? 'Change forecast city' : 'Choose a forecast city' }}</a>
            @endif
        </nav>
    </header>

    {{-- With too few pieces for any outfit, a prompt to add more is shown instead. --}}
    @if (empty($suggestions))
        <section class="mx-auto mt-12 max-w-xl space-y-3 rounded-md border border-dashed border-border p-8 text-center">
            <h2 class="font-display text-3xl">Build your first combination</h2>
            <p>Add a top and a bottom, or a dress and shoes, to get outfit suggestions.</p>
            <a class="inline-block underline" href="{{ route('clothing.create') }}">Add a piece</a>
        </section>
    @else
        <div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($suggestions as $suggestion)
                <article class="flex flex-col gap-4 rounded-md border border-border bg-card p-4">
                    <h2 class="font-display text-2xl">{{ $suggestion['items'][0]['name'] }} &amp; {{ $suggestion['items'][1]['name'] }}</h2>
                    <ul class="grid grid-cols-2 gap-3">
                        @foreach ($suggestion['items'] as $item)
                            <li class="min-w-0">
                                {{-- The photo, or the category name when there is no photo or it fails to load. --}}
                                <div class="flex aspect-square items-center justify-center rounded-sm bg-muted">
                                    @if ($item['image_url'])
                                        <img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" loading="lazy"
                                            class="size-full object-contain" onerror="this.hidden = true; this.nextElementSibling.hidden = false;">
                                        <span hidden class="font-display text-lg">{{ ucfirst($item['category']) }}</span>
                                    @else
                                        <span class="font-display text-lg">{{ ucfirst($item['category']) }}</span>
                                    @endif
                                </div>
                                <p class="mt-1 font-medium">{{ $item['name'] }}</p>
                                <p class="text-sm text-muted-foreground">{{ ucfirst($item['colour']) }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <a class="mt-auto inline-flex min-h-11 items-center justify-center rounded-md bg-primary px-4 text-primary-foreground"
                        href="{{ route('mirror', ['suggestion' => implode(',', array_column($suggestion['items'], 'id'))]) }}">Try in Mirror</a>
                </article>
            @endforeach
        </div>
    @endif
</x-layouts.app>
