@extends('layouts.base')
@section('body')
<div class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
    <div class="w-full max-w-sm"><div class="flex flex-col gap-8">
        <div class="flex flex-col items-center gap-4">
            <a href="{{ route('home') }}" aria-label="Home" class="flex flex-col items-center gap-2 font-medium"><x-app-logo-icon class="size-9 fill-current" /></a>
            <div class="space-y-2 text-center"><h1 class="text-xl font-medium">@yield('heading')</h1><p class="text-sm text-muted-foreground">@yield('description')</p></div>
        </div>
        <div><x-status />@yield('content')</div>
    </div></div>
</div>
@endsection
