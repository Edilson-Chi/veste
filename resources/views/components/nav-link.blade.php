{{--
    A tab-style link, highlighted when it is the current page (aria-current="page").
--}}
@props(['href', 'active' => false])

<a href="{{ $href }}" @if ($active) aria-current="page" @endif
    {{ $attributes->class([
        'inline-flex min-h-11 items-center rounded-md px-3 font-label text-xs font-bold tracking-[0.2em] uppercase transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
        'bg-primary text-primary-foreground' => $active,
        'text-foreground hover:bg-accent' => ! $active,
    ]) }}>{{ $slot }}</a>
