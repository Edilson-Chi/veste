{{--
    Profile settings: name, username, bio, forecast city and email.
    The x-data busy flag disables the button while the form is sending, so it cannot be sent twice.
--}}
<x-layouts.settings title="Profile" description="Update your name and email address.">
    <form method="POST" action="{{ route('profile.update') }}" novalidate class="grid gap-6" x-data="{ busy: false }"
        x-on:submit="busy = true" x-on:pageshow.window="busy = false">
        @csrf
        @method('PATCH')

        <x-field name="name" label="Name" autocomplete="name" :value="auth()->user()->name" />

        <x-field name="username" label="Username" :value="auth()->user()->username" />

        <x-field name='bio' label='Bio' :multiline="true" rows="4" :value="auth()->user()->bio" maxlength="150"
            hint="Up to 150 characters." />

        {{-- Forecast city search: the cityPicker component fills the hidden coordinates when a match is picked. --}}
        <div x-data="cityPicker" data-endpoint="{{ route('forecast.cities') }}">
            <x-field name="location_label" label="Forecast city" :value="auth()->user()->location_label"
                autocomplete="off" x-ref="query" maxlength="120" x-on:input="search()"
                hint="Type a city name, choose a match, then save your profile." />
            <input type="hidden" name="latitude" x-ref="latitude" value="{{ old('latitude', auth()->user()->latitude) }}">
            <input type="hidden" name="longitude" x-ref="longitude" value="{{ old('longitude', auth()->user()->longitude) }}">
            <ul class="divide-y divide-border">
                <template x-for="city in matches" :key="city.latitude + ',' + city.longitude">
                    <li><button type="button" class="w-full p-2 text-left hover:underline" x-text="city.label" @click="select(city)"></button></li>
                </template>
            </ul>
            <p role="status" class="text-sm" x-text="message"></p>
        </div>

        <x-field name="email" label="Email" type="email" autocomplete="username" autocapitalize="none"
            spellcheck="false" :value="auth()->user()->email" />

        {{-- Reminder and resend link while the email address is unverified. --}}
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

    {{-- Hidden form used by the resend link above. --}}
    <form id="resend-verification" method="POST" action="{{ route('verification.send') }}" class="hidden">
        @csrf
    </form>

</x-layouts.settings>
