{{--
    A plain reading layout for the Terms and Privacy pages. They must be
    readable by visitors who are not signed in, so they cannot use the signed-in
    frame.
--}}
@props(['title' => null])

<x-layouts.base :title="$title">
    <div class="min-h-svh bg-muted text-foreground">
        <div class="mx-auto max-w-2xl px-6 py-10">
            <a href="{{ route('home') }}"
                class="rounded-sm font-display text-3xl font-medium tracking-[0.12em] focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">VESTE</a>

            <main class="mt-10 rounded-md bg-background p-6 sm:p-10">
                <h1 class="font-display text-4xl font-medium">{{ $title }}</h1>
                <p class="mt-2 font-label text-xs tracking-[0.2em] text-muted-foreground uppercase">
                    Draft for the COMP 3520 course project
                </p>

                <div class="mt-8 space-y-4 font-body text-lg leading-relaxed">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</x-layouts.base>
