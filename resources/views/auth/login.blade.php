{{--
    Log in page (also the home page): email, password and "Keep me logged in".
    The x-data busy flag disables the button while the form is sending, so it cannot be sent twice.
--}}
<x-layouts.auth title="Log in">
    <h1 class="sr-only">Log in to Veste</h1>

    @if (session('status'))
        <p role="status" class="mb-6 text-center font-body text-lg text-moss dark:text-foreground">
            {{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login.store') }}" novalidate class="grid gap-6" x-data="{ busy: false }"
        x-on:submit="busy = true" x-on:pageshow.window="busy = false">
        @csrf

        <x-field name="email" label="Email" type="email" autocomplete="email" autocapitalize="none"
            spellcheck="false" placeholder="name@example.com" />

        <x-field name="password" label="Password" password autocomplete="current-password" />

        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
            <x-checkbox name="remember">Keep me logged in</x-checkbox>

            @if ($canResetPassword)
                <x-text-link :href="route('password.request')" class="font-body text-lg italic">Forgot password?</x-text-link>
            @endif
        </div>

        {{-- Login not set up im guessting its because of the database --}}
        <x-button class="w-full" data-test="login-button" x-bind:disabled="busy">Log in</x-button>

        <p class="text-center font-body text-lg">
            New to Veste?
            <x-text-link :href="route('signup')" class="italic">Create an account</x-text-link>
        </p>
    </form>
</x-layouts.auth>
