{{--
    Forgot password: emails a reset link to the address entered.
    The x-data busy flag disables the button while the form is sending, so it cannot be sent twice.
--}}
<x-layouts.auth title="Forgot password" :tabs="false" heading="Forgot password"
    description="Enter your email to receive a password reset link.">
    @if (session('status'))
        <p role="status" class="mb-6 text-center font-body text-lg text-moss dark:text-foreground">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}" novalidate class="grid gap-6"
        x-data="{ busy: false }" x-on:submit="busy = true" x-on:pageshow.window="busy = false">
        @csrf

        <x-field name="email" label="Email" type="email" autocomplete="email" autocapitalize="none"
            spellcheck="false" placeholder="name@example.com" />

        <x-button class="w-full" data-test="email-password-reset-link-button" x-bind:disabled="busy">Email password
            reset link</x-button>

        <p class="text-center font-body text-lg">
            Or, return to
            <x-text-link :href="route('login')" class="italic">log in</x-text-link>
        </p>
    </form>
</x-layouts.auth>
