{{--
    The signed-in frame: the four main tabs (Closet, Add, Mirror, Profile) and the page content.
    Tabs sit at the bottom on phones and become a left sidebar from the md breakpoint,
    widening on hover or keyboard focus to show their labels.
--}}
@props(['title' => null])

{{-- Each tab: label, route name, whether it is active, and its SVG icon path. --}}
@php
    $tabs = [
        ['Closet', 'closet', request()->routeIs('closet'), 'M10 6a2 2 0 1 1 3 1.7c-.8.5-1 1-1 2.3v1l8.5 5a1.5 1.5 0 0 1-.8 2.8H4.3a1.5 1.5 0 0 1-.8-2.8L12 11'],
        ['Add', 'clothing.create', request()->routeIs('clothing.create'), 'M12 4v16M4 12h16'],
        ['Mirror', 'mirror', request()->routeIs('mirror', 'calendar.*', 'suggestions.*'), 'M18 9a6 7 0 1 1-12 0 6 7 0 1 1 12 0ZM12 16v5m-4 0h8'],
        ['Profile', 'profile.show', request()->routeIs('profile.*', 'security.*', 'appearance.*', 'preferences.*', 'google.*'), 'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM4 21v-1a8 8 0 0 1 16 0v1'],
    ];
@endphp

<x-layouts.base :title="$title">
    <div class="min-h-svh bg-background md:pl-20">
        <nav aria-label="Main" class="group fixed inset-x-0 bottom-0 z-40 flex items-center justify-evenly border-t border-border bg-background px-2 pt-1 pb-[calc(.25rem+env(safe-area-inset-bottom))] md:inset-y-0 md:right-auto md:w-20 md:flex-col md:items-stretch md:justify-center md:gap-6 md:border-0 md:px-4 md:py-2 md:transition-[width] md:duration-200 md:ease-out md:focus-within:w-52 md:hover:w-52 motion-reduce:transition-none">
            @foreach ($tabs as [$label, $route, $active, $icon])
                <a href="{{ route($route) }}" aria-label="{{ $label }}"
                    @if ($active) aria-current="{{ request()->routeIs($route) ? 'page' : 'location' }}" @endif
                    class="inline-flex size-12 items-center justify-center rounded-full md:w-full md:justify-start md:overflow-hidden md:px-3 focus-visible:ring-2 focus-visible:ring-ring {{ $active ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent' }}">
                    <svg aria-hidden="true" class="size-6 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="{{ $icon }}" />
                    </svg>
                    <span aria-hidden="true" class="ml-4 hidden whitespace-nowrap font-medium opacity-0 md:inline md:transition-opacity md:duration-150 md:group-hover:opacity-100 md:group-focus-within:opacity-100 motion-reduce:transition-none">{{ $label }}</span>
                </a>
            @endforeach
        </nav>

        <main class="mx-auto max-w-6xl px-4 pt-6 pb-[calc(5rem+env(safe-area-inset-bottom))] sm:px-6 md:py-10">
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
