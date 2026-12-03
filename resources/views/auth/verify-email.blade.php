{{--
    Shown to users who still need to verify their email, with a button to resend the link.
--}}
<x-layouts.auth title="Email verification" :tabs="false" heading="Verify your email"
    description="Please verify your email address by clicking the link we just emailed to you.">
    @if (session('status') === 'verification-link-sent')
        <p role="status" class="mb-6 text-center font-body text-lg text-moss dark:text-foreground">
            A new verification link has been sent to the email address you provided during registration.
        </p>
    @endif

    <div class="grid gap-6 text-center">
        <form method="POST" action="{{ route('verification.send') }}" class="grid"
            x-data="{ busy: false }" x-on:submit="busy = true" x-on:pageshow.window="busy = false">
            @csrf
            <x-button variant="outline" x-bind:disabled="busy">Resend verification email</x-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="font-body text-lg underline decoration-foreground/40 underline-offset-4 hover:decoration-current focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">Log
                out</button>
        </form>
    </div>
</x-layouts.auth>
