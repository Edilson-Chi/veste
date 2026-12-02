<x-layouts.settings title="Profile" description="Update your name and email address.">
    <form method="POST" action="{{ route('profile.update') }}" novalidate class="grid gap-6" x-data="{ busy: false }"
        x-on:submit="busy = true" x-on:pageshow.window="busy = false">
        @csrf
        @method('PATCH')

        <x-field name="name" label="Name" autocomplete="name" :value="auth()->user()->name" />

        <x-field name="username" label="Username" :value="auth()->user()->username" />

        <x-field name='bio' label='Bio' :multiline="true" rows="4" :value="auth()->user()->bio" maxlength="150"
            hint="Up to 150 characters." />

        <x-field name="location_label" label="Forecast city" :value="auth()->user()->location_label"
            hint="Optional. Enter a city and country code, such as Vancouver,CA, to get OpenWeather forecasts." />

        <x-field name="email" label="Email" type="email" autocomplete="username" autocapitalize="none"
            spellcheck="false" :value="auth()->user()->email" />

        @if ($mustVerifyEmail && auth()->user()->email_verified_at === null)
            <div class="font-body text-lg text-muted-foreground">
                <p>
                    Your email address is unverified.
                    <button type="submit" form="resend-verification"
                        class="text-foreground underline decoration-foreground/40 underline-offset-4 hover:decoration-current">Click
                        here to re-send the verification email.</button>
                </p>

                @if (session('status') === 'verification-link-sent')
                    <p role="status" class="mt-2 text-moss dark:text-foreground">A new verification link has been sent
                        to your email address.</p>
                @endif
            </div>
        @endif

        <div>
            <x-button data-test="update-profile-button" x-bind:disabled="busy">Save</x-button>
        </div>
    </form>

    <form id="resend-verification" method="POST" action="{{ route('verification.send') }}" class="hidden">
        @csrf
    </form>

    <div class="space-y-4 border-t border-border pt-4">
        {{-- Log Out button --}}
        <div>
            <h3 class="font-display text-2xl text-destructive">Log out from Veste</h3>
        </div>
        <div class="flex items-center gap-4" x-data>
            <x-button type="button" x-on:click="$refs.logOutDialog.showModal()"
                class="inline-flex min-h-11 items-center rounded-sm px-2 font-label text-xs font-bold tracking-[0.2em] uppercase hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
                Log out
            </x-button>

            <dialog x-ref="logOutDialog" aria-labelledby="logout-dialog"
                class=" m-auto w-[calc(100%-2rem)] max-w-md rounded-md border border-border bg-background p-6 text-foreground">
                <form method="POST" action="{{ route('logout') }}" x-data="{ busy: false }" x-on:submit="busy = true">
                    @csrf
                    <h3 id="log-out-title" class="font-display text-2xl font-medium">Log Out?</h3>
                    <p class="mt-2 font-body text-lg text-muted-foreground">Are you sure you want to log out from
                        {{ auth()->user()->name }}'s account?</p>
                    <div class="flex justify-end gap-3">
                        <x-button type="button" variant="outline"
                            x-on:click="$el.closest('dialog').close()">Cancel</x-button>
                        <x-button variant="destructive" data-test="confirm-logout-user-button"
                            x-blind:disabled="busy">Log Out</x-button>
                    </div>
                </form>
            </dialog>
        </div>

        <div class="border-t pt-4">
            <h3 class="font-display text-2xl font-medium">Delete account</h3>
            <p class="mt-1 font-body text-lg text-muted-foreground">Delete your account and all of its resources.</p>
        </div>

        <div class="space-y-4 rounded-md border border-destructive/30 bg-destructive/5 p-4">
            <p class="font-body text-lg text-destructive">
                <strong>Warning.</strong> Please proceed with caution, this cannot be undone.
            </p>

            <div x-data>
                <x-button type="button" variant="destructive" data-test="delete-user-button"
                    x-on:click="$refs.deleteDialog.showModal()">Delete account</x-button>

                {{-- A native <dialog> gives a focus trap and Escape-to-close for free. --}}
                <dialog x-ref="deleteDialog" aria-labelledby="delete-title"
                    @if ($errors->has('password')) x-init="$el.showModal()" @endif
                    class="m-auto w-[calc(100%-2rem)] max-w-md rounded-md border border-border bg-background p-6 text-foreground backdrop:bg-black/50">
                    <form method="POST" action="{{ route('profile.destroy') }}" novalidate class="grid gap-6"
                        x-data="{ busy: false }" x-on:submit="busy = true">
                        @csrf
                        @method('DELETE')

                        <div>
                            <h3 id="delete-title" class="font-display text-2xl font-medium">Are you sure you want to
                                delete your account?</h3>
                            <p class="mt-2 font-body text-lg text-muted-foreground">
                                Once your account is deleted, all of its resources and data will also be permanently
                                deleted. Please enter your password to confirm you would like to permanently delete your
                                account.
                            </p>
                        </div>

                        <x-field name="password" label="Password" password autocomplete="current-password" />

                        <div class="flex justify-end gap-3">
                            <x-button type="button" variant="outline"
                                x-on:click="$el.closest('dialog').close()">Cancel</x-button>
                            <x-button variant="destructive" data-test="confirm-delete-user-button"
                                x-bind:disabled="busy">Delete account</x-button>
                        </div>
                    </form>
                </dialog>
            </div>
        </div>
    </div>
</x-layouts.settings>
