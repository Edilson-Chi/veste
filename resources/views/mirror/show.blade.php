{{--
    Mirror (VSEPG6-84, VSEPG6-85): add the user's pieces to a canvas, then drag,
    resize, layer and remove them. The `mirror` component lives in
    public/js/mirror.js; see design decision D38.
--}}
<x-layouts.app title="Mirror">
    {{-- Not public/mirror/: a folder named like the /mirror page would hide the page. --}}
    <script src="{{ asset('js/mirror.js') }}?v={{ filemtime(public_path('js/mirror.js')) }}"></script>

    <div class="flex flex-col items-center gap-3 text-center">
        <h1 class="font-display text-5xl font-medium">Mirror</h1>
        <p class="font-label text-xs tracking-[0.2em] text-muted-foreground uppercase">Build an outfit</p>
        <a class="underline" href="{{ route('suggestions.index') }}">Style me</a>
    </div>

    @if ($pieces->isEmpty())
        <div class="mx-auto mt-6 flex max-w-xl flex-col items-center gap-3 text-center">
            <p class="font-body text-2xl">Nothing to style yet</p>
            <p class="font-body text-lg text-muted-foreground">Add a few pieces to your closet, then come back to
                build outfits.</p>
            <a href="{{ route('clothing.create') }}"
                class="mt-4 inline-flex h-12 items-center justify-center rounded-md bg-primary px-6 font-label text-sm font-bold tracking-[0.2em] text-primary-foreground uppercase hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none">Add
                a piece</a>
        </div>
    @else
        <div class="mt-10 grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]" data-test="mirror"
            x-data="mirror({
                pieces: @js($pieces),
                categories: @js($categories),
                draftKey: @js('veste.mirror.draft.' . auth()->id() . ($suggestion ? '.suggestion.' . implode('-', $suggestion) : '')),
                suggestion: @js($suggestion),
                outfits: @js($outfits),
                urls: {
                    store: @js(route('mirror.outfits.store')),
                    outfit: @js(route('mirror.outfits.destroy', ['outfit' => '__ID__'])),
                },
                csrf: @js(csrf_token()),
            })"
            x-on:pointermove.window="drag($event)" x-on:pointerup.window="release($event)"
            x-on:pointercancel.window="release($event)">

            {{-- Saved outfits, newest first. Tap one to put it on the canvas. --}}
            <section aria-labelledby="saved-heading" class="lg:col-span-2" data-test="saved-outfits">
                <h2 id="saved-heading" class="font-label text-xs font-bold tracking-[0.2em] uppercase">Saved outfits</h2>

                <p x-show="saved.length === 0" class="mt-3 font-body text-lg text-muted-foreground">No saved outfits
                    yet. Build one below, name it and press Save.</p>

                <ul x-show="saved.length > 0" x-cloak class="mt-3 flex gap-3 overflow-x-auto pb-2">
                    <template x-for="outfit in saved" :key="outfit.id">
                        <li class="relative w-44 shrink-0">
                            <button type="button" x-on:click="openOutfit(outfit)"
                                x-bind:aria-pressed="openId === outfit.id ? 'true' : 'false'"
                                class="flex w-full flex-col overflow-hidden rounded-md border border-border bg-card text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                x-bind:class="openId === outfit.id && 'border-primary ring-1 ring-primary'">
                                <span class="relative block aspect-[4/3] w-full bg-muted/40">
                                    <template x-for="(piece, index) in piecesIn(outfit).slice(0, 4)" :key="piece.id">
                                        <span class="absolute inset-0">
                                            <template x-if="piece.image">
                                                <img x-bind:src="piece.image" alt="" loading="lazy"
                                                    class="size-full object-contain"
                                                    x-bind:style="`transform: translateX(${(index - (Math.min(piecesIn(outfit).length, 4) - 1) / 2) * 18}%)`">
                                            </template>
                                        </span>
                                    </template>
                                </span>
                                <span class="truncate px-2 pt-1 font-body text-base" x-text="outfit.name"></span>
                                <span class="px-2 pb-1 font-label text-[0.65rem] tracking-[0.15em] text-muted-foreground uppercase"
                                    x-text="piecesIn(outfit).length + (piecesIn(outfit).length === 1 ? ' piece' : ' pieces')"></span>
                            </button>
                            <button type="button" x-on:click="deleteOutfit(outfit)"
                                x-bind:aria-label="'Delete ' + outfit.name"
                                class="absolute top-1 right-1 inline-flex size-8 items-center justify-center rounded-full bg-card/90 font-body text-lg leading-none hover:text-destructive focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">&times;</button>
                        </li>
                    </template>
                </ul>
            </section>

            {{-- Canvas --}}
            <section aria-labelledby="canvas-heading" class="flex flex-col gap-3">
                <h2 id="canvas-heading" class="sr-only">Canvas</h2>

                <div x-ref="canvas" data-test="mirror-canvas"
                    class="relative mx-auto aspect-[3/4] w-full max-w-lg overflow-hidden rounded-md border border-border bg-card"
                    x-on:pointerdown.self="selectedId = null">
                    <p x-show="placed.length === 0" x-cloak
                        class="pointer-events-none absolute inset-0 flex items-center justify-center px-10 text-center font-body text-lg text-muted-foreground">
                        Tap a piece in Your pieces to place it here.</p>

                    <template x-for="piece in placed" :key="piece.id">
                        <div class="absolute touch-none select-none" x-bind:style="style(piece)">
                            <div role="button" tabindex="0"
                                x-bind:aria-label="catalogue[piece.id].name + (selectedId === piece.id ? ', picked. Arrow keys move, plus and minus resize, Delete removes.' : '')"
                                x-bind:aria-pressed="selectedId === piece.id ? 'true' : 'false'"
                                x-on:pointerdown="grab($event, piece, 'move')"
                                x-on:focus="selectedId = piece.id"
                                x-on:keydown="keydown($event, piece)"
                                class="size-full cursor-grab rounded-sm outline-none active:cursor-grabbing"
                                x-bind:class="selectedId === piece.id && 'ring-2 ring-primary ring-offset-2 ring-offset-card'">
                                <template x-if="catalogue[piece.id].image">
                                    <img x-bind:src="catalogue[piece.id].image" x-bind:alt="catalogue[piece.id].name"
                                        draggable="false" class="pointer-events-none size-full object-contain">
                                </template>
                                <template x-if="! catalogue[piece.id].image">
                                    <span x-text="catalogue[piece.id].name"
                                        class="flex size-full items-center justify-center bg-muted/60 p-2 text-center font-body text-base"></span>
                                </template>
                            </div>
                            <span x-show="selectedId === piece.id" aria-hidden="true"
                                x-on:pointerdown.stop="grab($event, piece, 'resize')"
                                class="absolute -right-2 -bottom-2 size-5 cursor-nwse-resize rounded-full border-2 border-card bg-primary"></span>
                        </div>
                    </template>
                </div>

                {{-- Picked piece controls --}}
                <div x-show="selected" x-cloak class="mx-auto flex w-full max-w-lg flex-wrap items-center gap-2"
                    data-test="piece-controls">
                    <p class="mr-auto font-body text-lg" x-text="selected && catalogue[selected.id].name"></p>
                    <x-button type="button" variant="outline" class="h-10 px-3 text-xs"
                        x-on:click="bringToFront(selectedId)">Front</x-button>
                    <x-button type="button" variant="outline" class="h-10 px-3 text-xs"
                        x-on:click="sendToBack(selectedId)">Back</x-button>
                    <x-button type="button" variant="outline" class="h-10 px-3 text-xs" aria-label="Make smaller"
                        x-on:click="resize(selected, -5)">−</x-button>
                    <x-button type="button" variant="outline" class="h-10 px-3 text-xs" aria-label="Make bigger"
                        x-on:click="resize(selected, 5)">+</x-button>
                    <x-button type="button" variant="destructive" class="h-10 px-3 text-xs"
                        x-on:click="remove(selectedId)">Remove</x-button>
                </div>
            </section>

            {{-- Tray: the user's pieces, grouped by category --}}
            <aside aria-labelledby="tray-heading" class="lg:max-h-[46rem] lg:overflow-y-auto" data-test="mirror-tray">
                <h2 id="tray-heading" class="font-label text-xs font-bold tracking-[0.2em] uppercase">Your pieces</h2>

                <template x-for="group in tray" :key="group.value">
                    <div class="mt-5">
                        <h3 class="font-body text-xl" x-text="group.label"></h3>
                        <ul class="mt-2 grid grid-cols-3 gap-3">
                            <template x-for="piece in group.pieces" :key="piece.id">
                                <li>
                                    <button type="button" x-on:click="toggle(piece.id)"
                                        x-bind:aria-pressed="isPlaced(piece.id) ? 'true' : 'false'"
                                        class="flex w-full flex-col overflow-hidden rounded-md border border-border bg-card text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                        x-bind:class="isPlaced(piece.id) && 'border-primary ring-1 ring-primary'">
                                        <template x-if="piece.image">
                                            <img x-bind:src="piece.image" alt="" loading="lazy"
                                                class="aspect-square w-full bg-muted/40 object-contain">
                                        </template>
                                        <template x-if="! piece.image">
                                            <span class="aspect-square w-full bg-muted/40"></span>
                                        </template>
                                        <span class="truncate px-2 py-1 font-body text-base" x-text="piece.name"></span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
            </aside>

            {{-- Name and save the outfit (app/Mirror/OutfitController.php; overlaps VSEPG6-86, HK). --}}
            <section aria-labelledby="outfit-heading" class="grid gap-4 lg:col-span-2" data-test="outfit">
                <h2 id="outfit-heading" class="font-label text-xs font-bold tracking-[0.2em] uppercase">Outfit</h2>

                <div class="grid max-w-xl gap-1.5">
                    <label for="outfit-name" class="font-label text-xs font-bold tracking-[0.2em] uppercase">Outfit
                        name</label>
                    <input id="outfit-name" x-ref="name" type="text" maxlength="100" autocomplete="off"
                        x-model="name"
                        class="h-12 w-full rounded-none border-0 border-b border-input bg-transparent px-0 font-body text-lg outline-none focus-visible:border-foreground focus-visible:bg-accent/40">
                </div>

                <div class="flex flex-wrap gap-3">
                    <x-button type="button" data-test="save-outfit" x-on:click="saveOutfit()"
                        x-bind:disabled="saving">
                        <span x-text="saving ? 'Saving…' : 'Save outfit'">Save outfit</span>
                    </x-button>
                    <button type="button" x-on:click="clear()"
                        class="inline-flex h-12 items-center rounded-md px-4 font-label text-sm font-bold tracking-[0.2em] uppercase hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">Clear
                        canvas</button>
                </div>

                <p x-show="notice" x-cloak role="status" aria-live="polite" x-text="notice?.text"
                    class="max-w-xl rounded-md border px-4 py-3 font-body text-lg"
                    x-bind:class="notice?.type === 'error' ? 'border-destructive text-destructive' : 'border-moss'"></p>
            </section>
        </div>
    @endif
</x-layouts.app>
