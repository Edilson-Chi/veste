@php
    // Format entries for Alpine.js with resolved image URLs
    $entriesJson = $entries->map(
        fn($entry) => [
            'id' => $entry->id,
            'entry_date' => $entry->entry_date->format('Y-m-d'),
            'name' => $entry->name,
            'status' => $entry->status->value,
            'outfit_id' => $entry->outfit_id,
            'items' => $entry->items
                ->map(
                    fn($item) => [
                        'id' => $item->id,
                        'name' => $item->name,
                        'image_url' => route('clothing.image', $item),
                    ],
                )
                ->values(),
        ],
    );

    $eventsJson = $events->map(
        fn($dayEvents) => $dayEvents
            ->map(
                fn($e) => [
                    'id' => $e->id,
                    'title' => $e->title,
                ],
            )
            ->values(),
    );
@endphp

<x-layouts.app title="Calendar">
    <div x-data="vesteCalendar({{ $entriesJson->toJson() }}, {{ $eventsJson->toJson() }}, '{{ now()->format('Y-m-d') }}')" class="mx-auto max-w-lg pb-24">

        <!-- Header & Weather Card -->
        <div class="mb-6 flex items-start justify-between">
            <div>
                <h1 class="font-display text-4xl tracking-tight">{{ str(auth()->user()->name)->trim()->before(' ') }}'s
                    Calendar</h1>
                <p class="mt-1 text-[10px] tracking-[0.2em] uppercase opacity-70">
                    Plan and log outfits
                </p>
            </div>

            <div class="rounded-lg border border-border bg-muted px-3.5 py-2 text-right shadow-xs">
                <div class="text-lg leading-none font-semibold">9°</div>
                <div class="mt-1 text-[8px] tracking-widest uppercase opacity-65">Today</div>
            </div>
        </div>

        <!-- Connect Google Calendar Banner -->
        <div class="mb-6">
            @if ($hasGoogleConnected)
                <div
                    class="flex items-center justify-between rounded-md border border-border bg-muted px-4 py-3 text-xs">
                    <span class="tracking-[0.15em] uppercase">Google Calendar Connected</span>
                    <span class="opacity-60">Synced</span>
                </div>
            @else
                <a href="{{ route('profile.show') }}"
                    class="flex items-center gap-3 rounded-md border border-border px-4 py-3 transition hover:bg-muted">
                    <span
                        class="flex h-6 w-6 items-center justify-center rounded-full bg-foreground text-xs font-bold text-background">G</span>
                    <span class="text-[11px] tracking-[0.15em] uppercase">Connect Google Calendar</span>
                </a>
            @endif
        </div>

        <!-- Recent Logs -->
        <div class="mb-6">
            <h2 class="border-b border-border pb-2 text-[10px] tracking-[0.2em] uppercase opacity-70">
                Recent Logs
            </h2>

            @if ($recentLogs->isEmpty())
                <p class="mt-3 text-xs opacity-70">Nothing logged yet. Pick a day to start.</p>
            @else
                <div class="mt-3 flex gap-3 overflow-x-auto pb-1">
                    @foreach ($recentLogs as $log)
                        <button type="button" @click="selectedDate = '{{ $log->entry_date->format('Y-m-d') }}'"
                            class="flex shrink-0 items-center gap-2 rounded-lg border border-border bg-muted px-3 py-2 text-left">
                            @if ($log->items->first())
                                <img src="{{ route('clothing.image', $log->items->first()) }}" alt="{{ $log->name }}"
                                    class="h-8 w-8 object-contain">
                            @endif
                            <div>
                                <div class="font-display text-sm">{{ $log->name }}</div>
                                <div class="text-[10px] uppercase opacity-60">{{ $log->entry_date->format('M j') }}
                                </div>
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Monthly Calendar Grid Card -->
        <div class="mb-6 rounded-xl border border-border bg-muted p-5 shadow-xs">
            <div class="mb-4 flex items-center justify-between">
                <span class="font-display text-xl italic">{{ $currentDate->format('F Y') }}</span>
                <div class="flex gap-2">
                    <a href="{{ route('calendar.index', ['month' => $currentDate->copy()->subMonth()->format('Y-m')]) }}"
                        aria-label="Previous month"
                        class="flex h-7 w-7 items-center justify-center rounded-full border border-border text-xs hover:bg-background">
                     &lsaquo;
                    </a>

    <a href="{{ route('calendar.index', ['month' => $currentDate->copy()->addMonth()->format('Y-m')]) }}"
        aria-label="Next month"
        class="flex h-7 w-7 items-center justify-center rounded-full border border-border text-xs hover:bg-background">
        &rsaquo;
    </a>
</div>
            </div>

            <!-- Weekday Headers -->
            <div class="mb-2 grid grid-cols-7 text-center text-[9px] tracking-widest opacity-65">
                <span>MO</span><span>TU</span><span>WE</span><span>TH</span><span>FR</span><span>SA</span><span>SU</span>
            </div>

            <!-- Days Matrix -->
            <div class="grid grid-cols-7 gap-1.5 text-xs">
                @php
                    $gridStart = $currentDate->copy()->startOfMonth()->startOfWeek(\Carbon\CarbonInterface::MONDAY);
                    $gridEnd = $currentDate->copy()->endOfMonth()->endOfWeek(\Carbon\CarbonInterface::SUNDAY);
                @endphp

                @for ($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay())
                    @php
                        $dateKey = $day->format('Y-m-d');
                        $isToday = $dateKey === now()->format('Y-m-d');
                        $inCurrentMonth = $day->month === $currentDate->month;
                    @endphp

                    <button type="button" @click="selectDate('{{ $dateKey }}')"
                        :class="{
                            'ring-2 ring-foreground': selectedDate === '{{ $dateKey }}',
                            'bg-foreground text-background': {{ $isToday ? 'true' : 'false' }},
                            'bg-background': {{ $isToday ? 'false' : 'true' }},
                            'opacity-80': {{ $inCurrentMonth ? 'false' : 'true' }}
                        }"
                        class="relative flex aspect-square flex-col items-start justify-between overflow-hidden rounded border border-border/50 p-1 transition">
                        <span class="text-[10px]">{{ $day->day }}</span>

                        <template
                            x-if="entries['{{ $dateKey }}'] && entries['{{ $dateKey }}'].items.length > 0">
                            <img :src="entries['{{ $dateKey }}'].items[0].image_url" alt=""
                                class="mx-auto h-6 w-6 object-contain">
                        </template>
                    </button>
                @endfor
            </div>
        </div>

        <!-- Bottom Selected Day Panel -->
        <div>
            <!-- Date Badge & Weather -->
            <div class="mb-3 flex items-center gap-3">
                <span class="rounded bg-foreground px-2.5 py-1 text-[10px] tracking-widest text-background uppercase"
                    x-text="formatBadge(selectedDate)"></span>
                <span class="text-xs opacity-70">9°C, cloudy</span>
            </div>

            <!-- STATE A: Selected Date Has an Entry (Left Mockup Screen) -->
            <template x-if="currentEntry">
                <div>
                    <h3 class="mb-4 font-display text-2xl italic" x-text="currentEntry.name"></h3>

                    <div class="mb-4 grid grid-cols-2 gap-3">
                        <template x-for="item in currentEntry.items" :key="item.id">
                            <div>
                                <div
                                    class="flex aspect-square items-center justify-center rounded-lg border border-border bg-muted p-3">
                                    <img :src="item.image_url" :alt="item.name"
                                        class="max-h-full object-contain">
                                </div>
                                <p class="mt-1.5 truncate text-[11px] opacity-75" x-text="item.name"></p>
                            </div>
                        </template>
                    </div>

                    <div class="mb-3 grid grid-cols-2 gap-2">
                        <a :href="'{{ route('mirror') }}?outfit=' + (currentEntry.outfit_id || '')"
                            class="rounded bg-foreground py-3 text-center text-[10px] tracking-[0.15em] text-background uppercase">
                            Wear in Mirror
                        </a>

                        <form :action="'/calendar/' + currentEntry.id" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="w-full rounded border border-border py-3 text-[10px] tracking-[0.15em] uppercase hover:bg-muted">
                                Remove
                            </button>
                        </form>
                    </div>

                    <div class="flex items-center justify-between">
                        <button type="button" @click="showEventInput = !showEventInput"
                            class="rounded border border-border px-3 py-1.5 text-[10px] tracking-[0.15em] uppercase hover:bg-muted">
                            Add Event
                        </button>

                        <span
                            class="rounded bg-foreground px-3 py-1.5 text-[10px] tracking-[0.15em] text-background uppercase"
                            x-text="currentEntry.status"></span>
                    </div>
                </div>
            </template>

            <!-- STATE B: Selected Date is Empty (Right Mockup Screen) -->
            <template x-if="!currentEntry">
                <div>
                    <div class="mb-4 flex gap-2">
                        <span
                            class="rounded bg-foreground px-3 py-1.5 text-[10px] tracking-[0.15em] text-background uppercase">
                            Plan Outfit
                        </span>
                        <button type="button" @click="showEventInput = true"
                            class="rounded border border-border px-3 py-1.5 text-[10px] tracking-[0.15em] uppercase hover:bg-muted">
                            Add Event
                        </button>
                    </div>

                    <form action="{{ route('calendar.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="entry_date" :value="selectedDate">

                        <div class="mb-4">
                            <label for="event_name" class="mb-1 block text-[9px] tracking-[0.2em] uppercase opacity-70">
                                Name
                            </label>
                            <input id="event_name" type="text" name="name" x-model="draftEventName"
                                placeholder="Interview, brunch, date night"
                                class="w-full border-b border-border bg-transparent py-2 font-display text-sm focus:border-foreground focus:outline-none">
                        </div>

        <form action="{{ route('calendar.store') }}" method="POST">
            @csrf
            <input type="hidden" name="entry_date" :value="selectedDate">

            <div class="mb-4">
                <label for="event_name" class="mb-1 block text-[9px] tracking-[0.2em] uppercase opacity-70">
                    Name
                </label>
                <input id="event_name"
                       type="text"
                       name="name"
                       x-model="draftEventName"
                       placeholder="Interview, brunch, date night"
                       class="w-full border-b border-border bg-transparent py-2 font-display text-sm focus:border-foreground focus:outline-none">
            </div>

                            <!-- Saved Mirror Outfits -->
                            @if ($outfits->isNotEmpty())
                                <div class="mb-3 flex gap-3 overflow-x-auto pb-2">
                                    @foreach ($outfits as $outfit)
                                        <label class="shrink-0 cursor-pointer">
                                            <input type="radio" name="outfit_id" value="{{ $outfit->id }}"
                                                class="peer hidden">
                                            <div
                                                class="flex h-28 w-24 flex-col items-center justify-center rounded-lg border border-border bg-muted p-2 text-center peer-checked:border-foreground peer-checked:ring-1 peer-checked:ring-foreground">
                                                @if ($outfit->items->first())
                                                    <img src="{{ route('clothing.image', $outfit->items->first()) }}"
                                                        alt="{{ $outfit->name }}"
                                                        class="mb-1 h-12 w-12 object-contain">
                                                @endif
                                                <span
                                                    class="font-display text-[11px] leading-tight italic">{{ $outfit->name }}</span>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            @endif

                            <!-- Or Pick Individual Pieces from Closet -->
                            <div class="flex gap-3 overflow-x-auto pb-2">
                                @forelse($clothingItems as $item)
                                    <label class="shrink-0 cursor-pointer">
                                        <input type="checkbox" name="item_ids[]" value="{{ $item->id }}"
                                            class="peer hidden">
                                        <div
                                            class="flex h-28 w-24 flex-col items-center justify-center rounded-lg border border-border bg-muted p-2 text-center peer-checked:border-foreground peer-checked:ring-1 peer-checked:ring-foreground">
                                            <img src="{{ route('clothing.image', $item) }}"
                                                alt="{{ $item->name }}" class="mb-1 h-12 w-12 object-contain">
                                            <span
                                                class="line-clamp-2 font-display text-[10px] leading-tight">{{ $item->name }}</span>
                                        </div>
                                    </label>
                                @empty
                                    <p class="text-xs opacity-70">
                                        No items in your closet yet. <a href="{{ route('clothing.create') }}"
                                            class="underline">Add pieces first</a>.
                                    </p>
                                @endforelse
                            </div>
                        </label>
                    @empty
                        <p class="text-xs opacity-70">
                            No items in your closet yet. <a href="{{ route('clothing.create') }}" class="underline">Add pieces first</a>.
                        </p>
                    @endforelse
                </div>
            </div>

                        <button type="submit"
                            class="w-full rounded bg-foreground py-3.5 text-[11px] tracking-[0.2em] text-background uppercase transition hover:opacity-90">
                            Plan It
                        </button>
                    </form>
                </div>
            </div>

            <button type="submit"
                    class="w-full rounded bg-foreground py-3.5 text-[11px] tracking-[0.2em] text-background uppercase transition hover:opacity-90"
                    x-text="selectedStatus === 'logged' ? 'Log Outfit' : 'Plan It'">
                Plan It
            </button>
        </form>
    </div>
</template>
        </div>

        <!-- Floating Bottom Navigation Pill (Matching Mockup) -->
        <nav aria-label="Bottom navigation"
            class="fixed bottom-5 left-1/2 z-40 flex -translate-x-1/2 items-center gap-2 rounded-full bg-foreground px-3 py-2 text-background shadow-lg">
            <a href="{{ route('closet') }}" class="p-2.5 opacity-80 hover:opacity-100" title="Closet">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 6a2 2 0 10-2-2c0 1.1.9 2 2 2zm0 0v2m0 0l-8 5.5A1 1 0 004.5 15h15a1 1 0 00.5-1.5L12 8z" />
                </svg>
            </a>

            <a href="{{ route('mirror') }}" class="p-2.5 opacity-80 hover:opacity-100" title="Mirror">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <ellipse cx="12" cy="10" rx="5" ry="7" />
                    <path d="M9 21h6M12 17v4" />
                </svg>
            </a>

            <a href="{{ route('clothing.create') }}"
                class="flex h-10 w-10 items-center justify-center rounded-full bg-background text-lg font-medium text-foreground shadow-xs"
                title="Add item">
                +
            </a>

            <a href="{{ route('calendar.index') }}"
                class="flex items-center gap-2 rounded-full bg-background px-4 py-2 text-[10px] font-medium tracking-widest text-foreground uppercase">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <rect x="3" y="4" width="18" height="18" rx="2" />
                    <path d="M16 2v4M8 2v4M3 10h18" />
                </svg>
                Calendar
            </a>

            <a href="{{ route('profile.show') }}" class="p-2.5 opacity-80 hover:opacity-100" title="Profile">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <circle cx="12" cy="8" r="4" />
                    <path d="M4 20c0-4 4-6 8-6s8 2 8 6" />
                </svg>
            </a>
        </nav>
    </div>

    <script>
        function vesteCalendar(entries, events, today) {
            return {
                entries,
                events,
                selectedDate: today,
                showEventInput: false,
                draftEventName: '',
                init() {
                    this.prefillEventName();
                },
                selectDate(dateStr) {
                    this.selectedDate = dateStr;
                    this.prefillEventName();
                },
                prefillEventName() {
                    const dayEvents = this.events[this.selectedDate];
                    this.draftEventName = (dayEvents && dayEvents.length > 0) ? dayEvents[0].title : '';
                },
                get currentEntry() {
                    return this.entries[this.selectedDate] || null;
                },
                formatBadge(dateStr) {
                    const d = new Date(dateStr + 'T00:00:00');
                    return d.toLocaleDateString('en-US', {
                        month: 'short',
                        day: 'numeric'
                    }).toUpperCase();
                }
            };
        }
    </script>
</x-layouts.app>
