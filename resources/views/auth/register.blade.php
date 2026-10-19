@extends('layouts.auth')
@section('title', 'Register')
@section('heading', 'Create an account')
@section('description', 'Enter your details below to create your account')
@section('content')
<form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6">
    @csrf
    <x-field name="name" label="Name" autocomplete="name" required autofocus placeholder="Full name" />
    <x-field name="email" label="Email address" type="email" autocomplete="email" required placeholder="email@example.com" />
    <x-field name="password" label="Password" type="password" autocomplete="new-password" :passwordrules="$passwordRules" required />
    <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" :passwordrules="$passwordRules" required />
    <x-button class="w-full" data-test="register-user-button">Create account</x-button>
    <p class="text-center text-sm text-muted-foreground">Already have an account? <x-text-link :href="route('login')">Log in</x-text-link></p>
</form>
@endsection
