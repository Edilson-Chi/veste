@extends('layouts.auth')
@section('title', 'Reset password')
@section('heading', 'Reset password')
@section('description', 'Please enter your new password below')
@section('content')
<form method="POST" action="{{ route('password.update') }}" class="space-y-6">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-field name="email" label="Email" type="email" :value="$email" autocomplete="email" required />
    <x-field name="password" label="Password" type="password" autocomplete="new-password" :passwordrules="$passwordRules" required autofocus />
    <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" :passwordrules="$passwordRules" required />
    <x-button class="w-full" data-test="reset-password-button">Reset password</x-button>
</form>
@endsection
