@extends('layouts.settings')
@section('title', 'Profile settings')
@section('settings')
<div class="space-y-6">
    <x-heading title="Profile" description="Update your name and email address" />
    <form method="POST" action="{{ route('profile.update') }}" class="space-y-6">
        @csrf @method('PATCH')
        <x-field name="name" label="Name" :value="auth()->user()->name" autocomplete="name" required />
        <x-field name="email" label="Email address" type="email" :value="auth()->user()->email" autocomplete="username" required />
        <x-button data-test="update-profile-button">Save</x-button>
    </form>
    @if($mustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
        <form method="POST" action="{{ route('verification.send') }}" class="text-sm text-muted-foreground">@csrf Your email address is unverified. <button class="text-foreground underline">Click here to re-send the verification email.</button></form>
    @endif
</div>
<x-delete-user />
@endsection
