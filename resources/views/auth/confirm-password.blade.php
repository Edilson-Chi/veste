{{--
    Asks for the password again before a sensitive page (Fortify's password confirmation).
    The x-data busy flag disables the button while the form is sending, so it cannot be sent twice.
--}}
<x-layouts.auth title="Confirm password" :tabs="false" heading="Confirm password"
    description="This is a secure area of the application. Please confirm your password before continuing.">
    <form method="POST" action="{{ route('password.confirm.store') }}" novalidate class="grid gap-6"
        x-data="{ busy: false }" x-on:submit="busy = true" x-on:pageshow.window="busy = false">
        @csrf

        <x-field name="password" label="Password" password autocomplete="current-password" />

        <x-button class="w-full" data-test="confirm-password-button" x-bind:disabled="busy">Confirm password</x-button>
    </form>
</x-layouts.auth>
