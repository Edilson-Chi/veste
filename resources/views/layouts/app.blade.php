@extends('layouts.base')
@section('body')
<div class="flex min-h-svh w-full bg-sidebar p-2" data-app-shell>
    <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col gap-4 bg-sidebar p-4 text-sidebar-foreground md:static md:w-64 md:shrink-0" @if(request()->cookie('sidebar_state') === 'false') hidden @endif>
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-semibold"><span class="flex size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground"><x-app-logo-icon class="size-5 fill-current" /></span>{{ config('app.name') }}</a>
        <nav aria-label="Main navigation" class="flex-1"><a href="{{ route('dashboard') }}" @class(['flex items-center gap-2 rounded-md p-2 text-sm hover:bg-sidebar-accent', 'bg-sidebar-accent' => request()->routeIs('dashboard')])><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z" /></svg>Dashboard</a></nav>
        <div class="space-y-2 text-sm"><a class="block p-2 hover:underline" href="https://github.com/laravel/laravel">Repository</a><a class="block p-2 hover:underline" href="https://laravel.com/docs">Documentation</a></div>
        <details class="rounded-md p-2 hover:bg-sidebar-accent"><summary class="cursor-pointer list-none" data-test="sidebar-menu-button"><span class="block truncate text-sm font-semibold">{{ auth()->user()->name }}</span><span class="block truncate text-xs text-muted-foreground">{{ auth()->user()->email }}</span></summary><div class="mt-3 space-y-3"><a class="block text-sm" href="{{ route('profile.edit') }}">Settings</a><form method="POST" action="{{ route('logout') }}">@csrf<button class="text-sm" data-test="logout-button">Log out</button></form></div></details>
    </aside>
    <main class="flex min-w-0 flex-1 flex-col overflow-x-clip rounded-xl bg-background shadow-xs">
        <header class="flex h-16 shrink-0 items-center gap-3 border-b border-sidebar-border/50 px-6 md:px-4"><button type="button" data-sidebar-toggle aria-controls="app-sidebar" aria-expanded="{{ request()->cookie('sidebar_state') === 'false' ? 'false' : 'true' }}" class="rounded-md p-2 hover:bg-accent" aria-label="Toggle sidebar"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/></svg></button><nav aria-label="Breadcrumb" class="text-sm">@yield('title', 'Dashboard')</nav></header>
        <div class="px-4 pt-4"><x-status /></div>
        @yield('content')
    </main>
</div>
@endsection
