{{--
    Placeholder landing page after login (FR011-LS011). The real Closet grid,
    filters and search arrive in Sprint 2; this shows the empty state the spec
    asks for so the sign in flow has somewhere real to land.
--}}
<x-layouts.app title="Closet">
    <div class="mx-auto flex max-w-xl flex-col items-center gap-3 px-6 py-16 text-center">
        <h1 class="font-display text-5xl font-medium">Closet</h1>
        <p class="font-label text-xs tracking-[0.2em] text-muted-foreground uppercase">0 pieces</p>
        <p class="mt-6 font-body text-2xl">Your closet is empty</p>
        <p class="font-body text-lg text-muted-foreground">Add your first pieces to start building outfits.</p>
    </div>
</x-layouts.app>
