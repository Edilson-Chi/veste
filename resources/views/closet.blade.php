{{--
    Landing page after login (FR011-LS011). Lists the user's pieces, newest
    first. Filters and search arrive with the full Closet ticket.
--}}
<x-layouts.app title="Closet">
    <div class="flex flex-col items-center gap-3 text-center">
        <h1 class="font-display text-5xl font-medium">Closet</h1>
        <p class="font-label text-xs tracking-[0.2em] text-muted-foreground uppercase">
            {{ trans_choice(':count piece|:count pieces', $items->count()) }}</p>
    </div>

    @if ($items->isEmpty())
        <div class="mx-auto mt-6 flex max-w-xl flex-col items-center gap-3 text-center">
            <p class="font-body text-2xl">Your closet is empty</p>
            <p class="font-body text-lg text-muted-foreground">Add your first pieces to start building outfits.</p>
            <a href="{{ route('clothing.create') }}"
                class="mt-4 inline-flex h-12 items-center justify-center rounded-md bg-primary px-6 font-label text-sm font-bold tracking-[0.2em] text-primary-foreground uppercase hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none">Add
                a piece</a>
        </div>
    @else
        <ul class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($items as $item)
                <li class="overflow-hidden rounded-md border border-border bg-card">
                    @if ($item->image_path)
                        <img src="{{ route('clothing.image', $item) }}" alt="{{ $item->name }}" loading="lazy"
                            class="aspect-square w-full bg-muted/40 object-contain">
                    @endif
                    <div class="px-3 py-2">
                        <p class="font-body text-lg">{{ $item->name }}</p>
                        <p class="font-label text-xs tracking-[0.2em] text-muted-foreground uppercase">
                            {{ $item->colour }} · {{ $item->category->value }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.app>
