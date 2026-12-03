{{--
    Appearance settings: Light, Dark or System theme for this device.
--}}
<x-layouts.settings title="Appearance" description="Choose how Veste looks on this device.">
    {{-- The `appearance` component (resources/js/app.js) saves the choice and applies it at once. --}}
    <div x-data="appearance()" role="radiogroup" aria-label="Colour theme"
        class="inline-flex gap-1 rounded-md bg-muted p-1">
        <template x-for="option in options" x-bind:key="option.value">
            <button type="button" role="radio" x-bind:aria-checked="mode === option.value"
                x-on:click="set(option.value)" x-text="option.label"
                class="min-h-11 rounded-md px-4 font-label text-xs font-bold tracking-[0.2em] uppercase transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                x-bind:class="mode === option.value ? 'bg-primary text-primary-foreground' : 'text-foreground hover:bg-accent'"></button>
        </template>
    </div>
</x-layouts.settings>
