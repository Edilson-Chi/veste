@extends('layouts.auth')
@section('title', 'Log in')
@section('heading', 'Log in to your account')
@section('description', 'Enter your email and password below to log in')
@section('content')
<form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
    @csrf
    <x-field name="email" label="Email address" type="email" autocomplete="email" placeholder="email@example.com" required autofocus />
    <div class="space-y-2">
        @if($canResetPassword)<div class="text-right text-sm"><x-text-link :href="route('password.request')">Forgot your password?</x-text-link></div>@endif
        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
    </div>
    <label class="flex items-center gap-3 text-sm"><input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-4 rounded border-input accent-primary"> Remember me</label>
    <x-button class="w-full" data-test="login-button">Log in</x-button>
    @if(Route::has('register'))<p class="text-center text-sm text-muted-foreground">Don't have an account? <x-text-link :href="route('register')">Sign up</x-text-link></p>@endif
</form>
@endsection
