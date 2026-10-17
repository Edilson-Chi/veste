<x-layouts.settings title="Security"
    description="Use a long, random password to keep your account secure.">
    <form method="POST" action="{{ route('user-password.update') }}" novalidate class="grid gap-6"
        x-data="{ busy: false }" x-on:submit="busy = true" x-on:pageshow.window="busy = false">
        @csrf
        @method('PUT')

        <x-field name="current_password" label="Current password" password autocomplete="current-password" />

        <x-field name="password" label="New password" password autocomplete="new-password"
            hint="8+ characters with upper and lower case, a number and a special character." />

        <x-field name="password_confirmation" label="Confirm password" password autocomplete="new-password" />

        <div>
            <x-button data-test="update-password-button" x-bind:disabled="busy">Save</x-button>
        </div>
    </form>
</x-layouts.settings>
