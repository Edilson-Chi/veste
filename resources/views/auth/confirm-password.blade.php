@extends('layouts.auth')
@section('title', 'Confirm password')
@section('heading', 'Confirm password')
@section('description', 'This is a secure area of the application. Please confirm your password before continuing.')
@section('content')
<form method="POST" action="{{ route('password.confirm.store') }}" class="space-y-6">
    @csrf
    <x-field name="password" label="Password" type="password" autocomplete="current-password" required autofocus />
    <x-button class="w-full" data-test="confirm-password-button">Confirm password</x-button>
</form>
@endsection
