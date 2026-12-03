{{--
    Privacy and preferences: one checkbox per setting from PreferencesController::OPTIONS.
--}}
<x-layouts.settings title="Privacy and preferences">
    <form method="POST" action="{{ route('preferences.update') }}" class="space-y-5">
        @csrf
        @method('PUT')
        @foreach ($options as $field => $label)
            <label class="flex items-center gap-3">
                {{-- The hidden 0 is sent when the box is unticked, so every setting is always submitted. --}}
                <input type="hidden" name="{{ $field }}" value="0">
                <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $values[$field]))>
                {{ $label }}
            </label>
            @error($field) <p role="alert">{{ $message }}</p> @enderror
        @endforeach
        <x-button>Save preferences</x-button>
    </form>
</x-layouts.settings>
