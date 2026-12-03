{{-- Settings pages: the signed-in frame plus a sub-navigation. --}}
@props(['title'])

<x-layouts.app :title="$title">
    <div class="mx-auto max-w-4xl">
        <h1 class="font-display text-5xl font-medium">Settings</h1>
        <p class="mt-2 font-label text-xs tracking-[0.2em] text-muted-foreground uppercase">Manage your account</p>

        <div class="mt-10 grid gap-8 lg:grid-cols-[14rem_1fr]">
            <nav aria-label="Settings" class="flex flex-wrap gap-2 lg:flex-col">
                <x-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.edit')">Profile</x-nav-link>
                <x-nav-link :href="route('security.edit')" :active="request()->routeIs('security.edit')">Security</x-nav-link>
                <x-nav-link :href="route('appearance.edit')" :active="request()->routeIs('appearance.edit')">Appearance</x-nav-link>
                <x-nav-link :href="route('preferences.edit')" :active="request()->routeIs('preferences.edit')">Privacy and preferences</x-nav-link>
                <x-nav-link :href="route('google.edit')" :active="request()->routeIs('google.edit')">Google Calendar</x-nav-link>
            </nav>

            <section class="max-w-xl space-y-10">
                <div>
                    <h2 class="font-display text-3xl font-medium">{{ $title }}</h2>
                    @isset($description)
                        <p class="mt-2 font-body text-lg text-muted-foreground">{{ $description }}</p>
                    @endisset
                </div>

                {{ $slot }}
            </section>
        </div>
    </div>
</x-layouts.app>
