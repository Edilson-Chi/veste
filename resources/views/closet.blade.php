<x-layouts.app title="Closet">
    @php
        $isPreview = $pieces->isEmpty();
        $previewPieces = [
            ['name' => 'Everyday crewneck', 'category' => 'tops', 'colour' => 'Oatmeal', 'colour_hex' => '#d9c6b4', 'image_url' => null],
            ['name' => 'The white shirt', 'category' => 'tops', 'colour' => 'Soft white', 'colour_hex' => '#f1eee5', 'image_url' => null],
            ['name' => 'Straight-leg denim', 'category' => 'bottoms', 'colour' => 'Washed blue', 'colour_hex' => '#728aa2', 'image_url' => null],
            ['name' => 'Linen trousers', 'category' => 'bottoms', 'colour' => 'Sand', 'colour_hex' => '#c9b99d', 'image_url' => null],
            ['name' => 'The easy dress', 'category' => 'dresses', 'colour' => 'Olive', 'colour_hex' => '#77806a', 'image_url' => null],
            ['name' => 'Weekend trench', 'category' => 'outerwear', 'colour' => 'Stone', 'colour_hex' => '#b7aa91', 'image_url' => null],
            ['name' => 'Everyday sneakers', 'category' => 'shoes', 'colour' => 'Cream', 'colour_hex' => '#e4dfd3', 'image_url' => null],
            ['name' => 'Market tote', 'category' => 'accessories', 'colour' => 'Cocoa', 'colour_hex' => '#80624f', 'image_url' => null],
        ];
        $displayPieces = $isPreview ? $previewPieces : $pieces->all();
        $filterPieces = array_map(
            static fn (array $piece): array => ['name' => $piece['name'], 'category' => $piece['category']],
            $displayPieces,
        );
        $filters = [
            'all' => 'Everything',
            'tops' => 'Tops',
            'bottoms' => 'Bottoms',
            'dresses' => 'Dresses',
            'outerwear' => 'Outerwear',
            'shoes' => 'Shoes',
            'accessories' => 'Accessories',
        ];
    @endphp

    <div class="space-y-10 pb-12" x-data="closetPage(@js($filterPieces))">
        <section class="grid gap-8 border-b border-[#d9ddd5] pb-9 md:grid-cols-[minmax(0,1fr)_auto] md:items-end">
            <div class="max-w-3xl">
                <p class="font-label text-xs font-bold tracking-[0.22em] text-[#718071] uppercase">Your personal wardrobe</p>
                <h1 class="mt-4 font-serif text-5xl leading-[1.05] tracking-tight text-[#263d32] sm:text-6xl">
                    Getting dressed,<br class="hidden sm:block"> made <span class="italic text-[#9b755c]">simple.</span>
                </h1>
                <p class="mt-4 max-w-xl text-base leading-7 text-[#68736a] sm:text-lg">
                    A thoughtful home for the pieces you love and the outfits you make with them.
                </p>
            </div>

            <div class="flex items-center gap-3 border-t border-[#d9ddd5] pt-5 md:border-t-0 md:border-l md:pt-0 md:pl-8">
                <span class="font-serif text-5xl text-[#263d32]">{{ count($displayPieces) }}</span>
                <span class="max-w-24 font-label text-xs leading-5 tracking-[0.14em] text-[#718071] uppercase">
                    {{ $isPreview ? 'pieces in this preview' : 'pieces in your closet' }}
                </span>
            </div>
        </section>

        @if ($isPreview)
            <aside class="flex flex-col gap-2 rounded-xl border border-[#dfe3da] bg-[#f7f6f0] px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm leading-6 text-[#566458]">
                    <span class="font-semibold text-[#263d32]">A little inspiration to start.</span>
                    These sample staples are a preview; your own pieces will appear here when you add them.
                </p>
                <span class="shrink-0 font-label text-[0.65rem] font-bold tracking-[0.18em] text-[#8b725d] uppercase">Sample edit</span>
            </aside>
        @endif

        <section aria-label="Wardrobe pieces" class="space-y-6">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap gap-2" role="group" aria-label="Filter by category">
                    @foreach ($filters as $category => $label)
                        <button
                            type="button"
                            @click="activeCategory = '{{ $category }}'"
                            :aria-pressed="activeCategory === '{{ $category }}'"
                            :class="activeCategory === '{{ $category }}' ? 'bg-[#263d32] text-white' : 'bg-white text-[#526056] hover:bg-[#edf0e9]'"
                            class="min-h-10 rounded-full border border-[#dfe3da] px-4 font-label text-[0.68rem] font-bold tracking-[0.1em] uppercase transition-colors focus-visible:ring-2 focus-visible:ring-[#718071] focus-visible:outline-none"
                        >{{ $label }}</button>
                    @endforeach
                </div>

                <label class="relative block w-full lg:max-w-xs">
                    <span class="sr-only">Search wardrobe pieces</span>
                    <svg aria-hidden="true" class="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-[#718071]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <circle cx="10.8" cy="10.8" r="6.8"></circle>
                        <path d="m16 16 4.2 4.2"></path>
                    </svg>
                    <input
                        type="search"
                        x-model.debounce.150ms="search"
                        placeholder="Find a favourite piece"
                        class="h-11 w-full rounded-full border border-[#dfe3da] bg-white pr-4 pl-11 text-sm text-[#263d32] outline-none placeholder:text-[#929b91] focus:border-[#718071] focus:ring-2 focus:ring-[#718071]/20"
                    >
                </label>
            </div>

            <div class="grid grid-cols-2 gap-4 sm:gap-5 md:grid-cols-3 xl:grid-cols-4">
                @foreach ($displayPieces as $piece)
                    <article
                        data-piece
                        data-name="{{ $piece['name'] }}"
                        data-category="{{ $piece['category'] }}"
                        x-show="matches($el.dataset.name, $el.dataset.category)"
                        class="group min-w-0 overflow-hidden rounded-xl border border-[#e4e5dd] bg-white transition duration-200 hover:-translate-y-1 hover:shadow-lg hover:shadow-[#263d32]/[0.06]"
                    >
                        <div class="relative aspect-[4/4.5] overflow-hidden bg-[#f2f1e9] p-4 sm:p-6">
                            @if ($piece['image_url'])
                                <img src="{{ $piece['image_url'] }}" alt="{{ $piece['name'] }}" loading="lazy" class="size-full object-contain transition-transform duration-300 group-hover:scale-[1.04]">
                            @else
                                <svg aria-hidden="true" viewBox="0 0 180 190" class="size-full drop-shadow-[0_12px_12px_rgba(38,61,50,0.12)] transition-transform duration-300 group-hover:scale-[1.04]">
                                    <ellipse cx="90" cy="168" rx="54" ry="7" fill="#263d32" opacity=".08"></ellipse>
                                    @switch($piece['category'])
                                        @case('tops')
                                            <path d="m66 30-22 12-22 34 19 11 13-18-5 72h82l-5-72 13 18 19-11-22-34-22-12c-3 13-10 20-23 20s-20-7-23-20Z" fill="{{ $piece['colour_hex'] }}" stroke="#5d665a" stroke-width="2" stroke-linejoin="round"></path>
                                            <path d="M75 34c2 11 7 16 15 16s13-5 15-16" fill="none" stroke="#5d665a" stroke-width="2"></path>
                                            <path d="M90 53v73" stroke="#5d665a" stroke-width="1.5" opacity=".32"></path>
                                            @break
                                        @case('bottoms')
                                            <path d="M48 30h84l-8 52-9 58H88l-6-52-8 52H44l10-58-6-52Z" fill="{{ $piece['colour_hex'] }}" stroke="#5d665a" stroke-width="2" stroke-linejoin="round"></path>
                                            <path d="M48 42h82M89 33l-4 40" fill="none" stroke="#5d665a" stroke-width="2" opacity=".5"></path>
                                            @break
                                        @case('dresses')
                                            <path d="M68 29h44l8 24-9 15 25 77H44l25-77-9-15 8-24Z" fill="{{ $piece['colour_hex'] }}" stroke="#5d665a" stroke-width="2" stroke-linejoin="round"></path>
                                            <path d="M69 31c2 12 9 18 21 18s19-6 21-18M75 69h30" fill="none" stroke="#5d665a" stroke-width="2" opacity=".55"></path>
                                            @break
                                        @case('outerwear')
                                            <path d="m67 28-23 13-22 35 19 12 14-18-5 77h80l-5-77 14 18 19-12-22-35-23-13-14 21-14-21Z" fill="{{ $piece['colour_hex'] }}" stroke="#5d665a" stroke-width="2" stroke-linejoin="round"></path>
                                            <path d="m68 30 22 32 22-32M90 62v82M80 79l10 10 10-10" fill="none" stroke="#5d665a" stroke-width="2" opacity=".6"></path>
                                            @break
                                        @case('shoes')
                                            <path d="M25 108c13 0 24-12 30-27l14 7c7 17 20 25 37 29 9 2 15 8 15 17v8H25c-8 0-13-7-11-15l3-10c1-5 4-9 8-9Z" fill="{{ $piece['colour_hex'] }}" stroke="#5d665a" stroke-width="2" stroke-linejoin="round"></path>
                                            <path d="M104 117c12-2 23-10 29-25l14 6c8 17 19 24 34 28 8 3 12 9 12 17v6h-86c-8 0-13-7-11-15l2-9c1-4 3-7 6-8Z" fill="{{ $piece['colour_hex'] }}" stroke="#5d665a" stroke-width="2" stroke-linejoin="round"></path>
                                            <path d="M26 133h93m14 1h55" stroke="#5d665a" stroke-width="2"></path>
                                            @break
                                        @case('accessories')
                                            <path d="M42 70h96l-7 76H49l-7-76Z" fill="{{ $piece['colour_hex'] }}" stroke="#5d665a" stroke-width="2" stroke-linejoin="round"></path>
                                            <path d="M66 70V55c0-15 9-25 24-25s24 10 24 25v15" fill="none" stroke="#5d665a" stroke-width="5"></path>
                                            <path d="M43 83h94" stroke="#5d665a" stroke-width="2" opacity=".4"></path>
                                            @break
                                    @endswitch
                                </svg>
                            @endif
                            <span class="absolute top-3 right-3 rounded-full bg-white/80 px-2.5 py-1 font-label text-[0.58rem] font-bold tracking-[0.12em] text-[#657264] uppercase backdrop-blur-sm">
                                {{ $filters[$piece['category']] }}
                            </span>
                        </div>
                        <div class="flex items-start justify-between gap-2 p-3.5 sm:p-4">
                            <div class="min-w-0">
                                <h2 class="truncate font-serif text-lg leading-tight text-[#263d32] sm:text-xl">{{ $piece['name'] }}</h2>
                                <p class="mt-1.5 truncate text-xs text-[#7b857a]">{{ $piece['colour'] }}</p>
                            </div>
                            <span aria-label="{{ $piece['colour'] }}" class="mt-1 size-4 shrink-0 rounded-full border border-black/10" style="background-color: {{ $piece['colour_hex'] }}"></span>
                        </div>
                    </article>
                @endforeach
            </div>

            <p x-cloak x-show="filteredPieces.length === 0" role="status" class="rounded-xl border border-dashed border-[#cbd3c8] px-5 py-12 text-center text-sm text-[#68736a]">
                No pieces found. Try another search or category.
            </p>
        </section>
    </div>
</x-layouts.app>
