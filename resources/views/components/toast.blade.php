{{--
    One-off message after an action, such as "Welcome back". Controllers set it
    with ->with('toast', ['type' => 'success', 'message' => '...']).
--}}
@if (session('toast.message'))
    <div x-data="{ open: true }" x-init="setTimeout(() => open = false, 5000)" x-show="open" x-transition.opacity
        x-cloak role="status" aria-live="polite"
        class="fixed top-4 right-4 left-4 z-50 mx-auto flex max-w-sm items-start gap-3 rounded-md border bg-card px-4 py-3 font-body text-lg text-card-foreground shadow-lg sm:left-auto sm:mx-0 {{ session('toast.type') === 'error' ? 'border-destructive' : 'border-moss' }}">
        <p class="flex-1">{{ session('toast.message') }}</p>
        <button type="button" x-on:click="open = false" aria-label="Dismiss message"
            class="-mr-1 inline-flex size-8 shrink-0 items-center justify-center rounded-sm text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif
