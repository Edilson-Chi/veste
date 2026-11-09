<x-layouts.auth title="Sign up">
    <h1 class="sr-only">Create your Veste account</h1>

    {{-- signupForm (resources/js/app.js) drives the live checklist and the match check. --}}
    <form method="POST" action="{{ route('register.store') }}" novalidate class="grid gap-6" x-data="signupForm()"
        x-on:submit="busy = true" x-on:pageshow.window="busy = false">
        @csrf

        <div class="grid grid-cols-2 gap-4 sm:gap-6">
            <x-field name="first_name" label="First name" autocomplete="given-name" />
            <x-field name="last_name" label="Last name" autocomplete="family-name" />
        </div>

        <x-field name="username" label="Username" leading="@" autocomplete="username" autocapitalize="none"
            spellcheck="false" hint="Letters, numbers, dots or underscores." />

        <x-field name="email" label="Email" type="email" autocomplete="email" autocapitalize="none"
            spellcheck="false" placeholder="name@example.com" />

        <div class="grid gap-3">
            <x-field name="password" label="Password" password autocomplete="new-password"
                describedBy="password-checklist" x-model="password" />
            <x-password-checklist id="password-checklist" />
        </div>

        <div class="grid gap-1.5">
            <x-field name="password_confirmation" label="Confirm password" password autocomplete="new-password"
                describedBy="confirmation-mismatch" x-model="confirmation" x-on:blur="confirmationTouched = true" />

            @unless ($errors->has('password_confirmation'))
                <p id="confirmation-mismatch" x-show="mismatch" x-cloak role="alert"
                    class="font-body text-base text-destructive">Passwords don't match.</p>
            @endunless
        </div>

        <x-checkbox name="terms">
            I agree to the
            <x-text-link :href="route('terms')" target="_blank" rel="noopener noreferrer">Terms</x-text-link>
            and
            <x-text-link :href="route('privacy')" target="_blank" rel="noopener noreferrer">Privacy Policy</x-text-link>
        </x-checkbox>

        {{-- Not linked --}}
        <x-button class="w-full" data-test="register-user-button" x-bind:disabled="busy">Create account</x-button>


        <p class="text-center font-body text-lg">
            Already have an account?
            <x-text-link :href="route('login')" class="italic">Log in</x-text-link>
        </p>
    </form>
</x-layouts.auth>
