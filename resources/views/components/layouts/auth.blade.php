{{--
    The public frame for Log in, Sign up and the password pages: the VESTE
    masthead plus the form card.

    Phone first: stacked, masthead above the form, as in the mockups. From the
    `lg` breakpoint (1024px) the page splits, masthead left and form right.
    Pass :tabs="false" on pages that are not Log in / Sign up and give them a
    heading and description instead.
--}}
@props(['title' => null, 'tabs' => true, 'heading' => null, 'description' => null])

<x-layouts.base :title="$title">
    <div class="flex min-h-svh flex-col bg-muted text-foreground lg:grid lg:grid-cols-2">
        <header class="flex flex-col items-center justify-center pt-10 pb-7 lg:px-[8vw] lg:py-16">
            <a href="{{ route('home') }}" aria-label="Veste, go to the log in page"
                class="justify-center rounded-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
                <span
                    class="block font-display text-7xl leading-none font-medium tracking-[0.12em] whitespace-nowrap lg:text-[clamp(4rem,8.5vw,9rem)]">VESTE</span>
            </a>
            <p
                class="mt-1 justify-center font-medium text-xs md:text-lg lg:text-lg tracking-[0.25em] text-muted-foreground uppercase">
                Closet Management
            </p>
        </header>

        <main
            class="flex flex-1 items-start justify-center border-t border-border bg-background px-5 pt-8 pb-12 lg:items-center lg:border-t-0 lg:border-l lg:px-12 lg:py-16">
            <div class="w-full max-w-md">
                @if ($tabs)
                    <nav aria-label="Account" class="mb-8 flex justify-center gap-3">
                        <x-auth-tab :href="route('login')" :active="!request()->routeIs('signup')">Log in</x-auth-tab>
                        <x-auth-tab :href="route('signup')" :active="request()->routeIs('signup')">Sign up</x-auth-tab>
                    </nav>
                @endif

                @if ($heading)
                    <div class="mb-8 text-center">
                        <h1 class="font-display text-4xl font-medium">{{ $heading }}</h1>
                        @if ($description)
                            <p class="mt-3 font-body text-lg text-muted-foreground">{{ $description }}</p>
                        @endif
                    </div>
                @endif

                {{ $slot }}
            </div>
        </main>
    </div>
</x-layouts.base>
