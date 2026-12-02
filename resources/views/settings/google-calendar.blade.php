<x-layouts.settings title="Google Calendar">
    @error('google') <p role="alert">{{ $message }}</p> @enderror
    @if ($account = auth()->user()->googleAccount)
        <p>Connected as {{ $account->email }}</p>
        <form method="POST" action="{{ route('google.disconnect') }}">
            @csrf
            @method('DELETE')
            <x-button>Disconnect Google Calendar</x-button>
        </form>
    @else
        <form method="POST" action="{{ route('google.connect') }}">
            @csrf
            <x-button>Connect Google Calendar</x-button>
        </form>
    @endif
</x-layouts.settings>
