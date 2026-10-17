{{--
    Primary action by default. Inside a form with x-data="{ busy: false }" and
    x-on:submit="busy = true", pass x-bind:disabled="busy" to stop double submits.
--}}
@props(['variant' => 'primary', 'type' => 'submit'])

<button type="{{ $type }}"
    {{ $attributes->class([
        'inline-flex h-12 items-center justify-center rounded-md px-6 font-label text-sm font-bold tracking-[0.2em] uppercase transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none disabled:pointer-events-none disabled:opacity-60',
        'bg-primary text-primary-foreground hover:bg-primary/90' => $variant === 'primary',
        'border border-foreground/60 text-foreground hover:bg-accent' => $variant === 'outline',
        'bg-destructive text-destructive-foreground hover:bg-destructive/90' => $variant === 'destructive',
    ]) }}>{{ $slot }}</button>
