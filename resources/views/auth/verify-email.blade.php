@extends('layouts.auth')
@section('title', 'Email verification')
@section('heading', 'Verify email')
@section('description', 'Please verify your email address by clicking on the link we just emailed to you.')
@section('content')
<form method="POST" action="{{ route('verification.send') }}" class="space-y-6 text-center">
    @csrf
    <x-button variant="secondary">Resend verification email</x-button>
</form>
<form method="POST" action="{{ route('logout') }}" class="mt-6 text-center">@csrf<button class="text-sm underline" data-test="logout-button">Log out</button></form>
@endsection
