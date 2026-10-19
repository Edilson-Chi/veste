@extends('layouts.app')
@section('content')
<div class="px-4 py-6">
    <div class="mb-8 space-y-0.5"><h1 class="text-xl font-semibold tracking-tight">Settings</h1><p class="text-sm text-muted-foreground">Manage your profile and account settings</p></div>
    <div class="flex flex-col lg:flex-row lg:space-x-12">
        <aside class="w-full max-w-xl lg:w-48"><nav class="flex flex-col space-y-1" aria-label="Settings">
            @foreach(['profile.edit' => 'Profile', 'security.edit' => 'Security', 'appearance.edit' => 'Appearance'] as $route => $label)
                <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif @class(['rounded-md px-3 py-2 text-sm font-medium hover:bg-accent', 'bg-muted' => request()->routeIs($route)])>{{ $label }}</a>
            @endforeach
        </nav></aside>
        <hr class="my-6 lg:hidden">
        <div class="flex-1 md:max-w-2xl"><section class="max-w-xl space-y-12">@yield('settings')</section></div>
    </div>
</div>
@endsection
