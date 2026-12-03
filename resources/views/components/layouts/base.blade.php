{{--
    The HTML shell every page uses: <head>, theme setup, fonts, the built CSS/JS, and the toast.
    Log in and Sign up always follow the device's light/dark setting.
--}}
@props(['title' => null])

@php
    $systemThemeOnly = request()->routeIs('home', 'login', 'signup');
    $pageAppearance = $systemThemeOnly ? 'system' : $appearance ?? 'system';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    @if ($systemThemeOnly) data-system-theme-only @endif @class(['dark' => $pageAppearance === 'dark'])>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <title>{{ $title ? $title . ' - ' : '' }}{{ config('app.name', 'Veste') }}</title>

    {{-- Apply the saved light/dark choice before first paint so there is no flash. --}}
    <script>
        (function() {
            const appearance = '{{ $pageAppearance }}';

            if (appearance === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    {{-- Background colour set before the stylesheet loads, so the page never flashes white. --}}
    <style>
        html {
            background-color: #f2f0e3;
        }

        html.dark {
            background-color: #1a1a1a;
        }
    </style>

    <link id="site-favicon" rel="icon" href="/favicon-light.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @fonts

    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-background font-sans text-foreground antialiased">
    {{ $slot }}

    {{-- One-off success or error message set by the last action. --}}
    <x-toast />
</body>

</html>
