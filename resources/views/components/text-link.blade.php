{{--
    An underlined inline link in the Veste style.
--}}
@props(['href'])

<a href="{{ $href }}"
    {{ $attributes->class('underline decoration-foreground/40 underline-offset-4 hover:decoration-current focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none') }}>{{ $slot }}</a>
