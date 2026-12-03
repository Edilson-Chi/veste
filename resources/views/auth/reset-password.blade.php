{{--
    Reset password: sets a new password using the token from the emailed link.
    The x-data busy flag disables the button while the form is sending, so it cannot be sent twice.
--}}
<x-layouts.auth title="Reset password" :tabs="false" heading="Reset password"
    description="Please enter your new password below.">
    <form method="POST" action="{{ route('password.update') }}" novalidate class="grid gap-6"
        x-data="{ busy: false }" x-on:submit="busy = true" x-on:pageshow.window="busy = false">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-field name="email" label="Email" type="email" autocomplete="email" :value="$email" readonly />

        <x-field name="password" label="New password" password autocomplete="new-password"
            hint="8+ characters with upper and lower case, a number and a special character." />

        <x-field name="password_confirmation" label="Confirm password" password autocomplete="new-password" />

        <x-button class="w-full" data-test="reset-password-button" x-bind:disabled="busy">Reset password</x-button>
    </form>
</x-layouts.auth>
