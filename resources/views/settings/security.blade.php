@extends('layouts.settings')
@section('title', 'Security settings')
@section('settings')
<div class="space-y-6">
    <x-heading title="Update password" description="Ensure your account is using a long, random password to stay secure" />
    <form method="POST" action="{{ route('user-password.update') }}" class="space-y-6">
        @csrf @method('PUT')
        <x-field name="current_password" label="Current password" type="password" autocomplete="current-password" required />
        <x-field name="password" label="New password" type="password" autocomplete="new-password" :passwordrules="$passwordRules" required />
        <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" :passwordrules="$passwordRules" required />
        <x-button data-test="update-password-button">Save</x-button>
    </form>
</div>
@endsection
