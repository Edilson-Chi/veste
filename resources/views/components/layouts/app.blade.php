{{-- The signed-in frame: wordmark, main navigation and log out. --}}
@props(['title' => null])

<x-layouts.base :title="$title">
    <div class="min-h-svh bg-background">
        <header class="border-b border-border bg-muted">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-5 py-3">
                <a href="{{ route('closet') }}"
                    class="rounded-sm font-display text-2xl font-medium tracking-[0.12em] focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">VESTE</a>

                <nav aria-label="Main" class="flex flex-1 items-center gap-1">
                    <x-nav-link :href="route('closet')" :active="request()->routeIs('closet')">Closet</x-nav-link>
                    <x-nav-link :href="route('clothing.create')"
                        :active="request()->routeIs('clothing.create')">Add</x-nav-link>
                    <x-nav-link :href="route('mirror')" :active="request()->routeIs('mirror')">Mirror</x-nav-link>
                    <x-nav-link :href="route('profile.show')" :active="request()->routeIs('profile.show')">
                        Profile
                    </x-nav-link>
                    <x-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.edit', 'security.edit', 'appearance.edit')">Settings</x-nav-link>
                </nav>

                <div class="flex items-center gap-4">
                    <span
                        class="hidden font-body text-lg sm:inline">{{ auth()->user()->first_name ?? auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" data-test="logout-button"
                            class="inline-flex min-h-11 items-center rounded-sm px-2 font-label text-xs font-bold tracking-[0.2em] uppercase hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
                            Log out
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-5 py-10">
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>