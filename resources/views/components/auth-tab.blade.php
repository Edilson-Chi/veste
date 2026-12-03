{{--
    One of the Log in / Sign up tabs at the top of the auth card; the current page is highlighted.
--}}
@props(['href', 'active' => false])

<a href="{{ $href }}" @if ($active) aria-current="page" @endif
    {{ $attributes->class([
        'inline-flex min-h-11 items-center justify-center rounded-md border px-6 font-label text-sm font-bold tracking-[0.2em] uppercase transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none',
        'border-primary bg-primary text-primary-foreground' => $active,
        'border-foreground/60 text-foreground hover:bg-accent' => ! $active,
    ]) }}>{{ $slot }}</a>
