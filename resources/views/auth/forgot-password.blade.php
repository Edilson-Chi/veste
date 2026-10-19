@extends('layouts.auth')
@section('title', 'Forgot password')
@section('heading', 'Forgot password')
@section('description', 'Enter your email to receive a password reset link')
@section('content')
<form method="POST" action="{{ route('password.email') }}" class="space-y-6">
    @csrf
    <x-field name="email" label="Email address" type="email" autocomplete="email" required autofocus placeholder="email@example.com" />
    <x-button class="w-full" data-test="email-password-reset-link-button">Email password reset link</x-button>
    <p class="text-center text-sm text-muted-foreground">Or, return to <x-text-link :href="route('login')">log in</x-text-link></p>
</form>
@endsection
