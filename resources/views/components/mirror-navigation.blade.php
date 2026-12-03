{{--
    The Canvas / Suggestions / Calendar tabs shown on every Mirror page.
--}}
<nav aria-label="Mirror tools" class="mx-auto flex w-fit max-w-full flex-wrap justify-center gap-1 rounded-md border border-border p-1">
    <x-nav-link :href="route('mirror')" :active="request()->routeIs('mirror')">Canvas</x-nav-link>
    <x-nav-link :href="route('suggestions.index')" :active="request()->routeIs('suggestions.*')">Suggestions</x-nav-link>
    <x-nav-link :href="route('calendar.index')" :active="request()->routeIs('calendar.*')">Calendar</x-nav-link>
</nav>
