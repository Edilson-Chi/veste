{{--
    One labelled, underlined form field in the Veste editorial style: visible
    label, large serif text, and an error or hint wired up for screen readers.

    Props
      name        input name and id (unique within the page)
      label       visible label
      type        input type (ignored when :password is true)
      password    true for a password input with a Show / Hide toggle
      hint        help text shown while there is no error
      leading     decoration inside the left edge, for example "@"
      describedBy extra element ids that describe the field (for example a checklist)

    Errors come from the validation error bag. Passwords are never re-filled
    after a failed submit. Alpine attributes (x-model, x-on:blur) passed on the
    tag land on the input.
--}}
@props([
    'name',
    'fieldId' => null,
    'errorBag' => 'default',
    'label',
    'type' => 'text',
    'password' => false,
    'hint' => null,
    'leading' => null,
    'describedBy' => null,
    'value' => null,
    'multiline' => false,
])

@php
    $fieldId ??= $name;
    $error = $errors->getBag($errorBag)->first($name);
    $messageId = $error ? "{$fieldId}-error" : ($hint ? "{$fieldId}-hint" : null);
    $describedby = trim(implode(' ', array_filter([$messageId, $describedBy]))) ?: null;
@endphp

<div class="grid gap-1.5" @if ($password) x-data="{ visible: false }" @endif>
    <label for="{{ $fieldId }}"
        class="font-label text-xs font-bold tracking-[0.2em] uppercase">{{ $label }}</label>

    <div class="relative flex items-center">
        @if ($leading)
            <span aria-hidden="true"
                class="pointer-events-none absolute left-0 font-body text-lg text-muted-foreground">{{ $leading }}</span>
        @endif

        @if ($multiline)
            <textarea id="{{ $fieldId }}" name="{{ $name }}" @if ($error) aria-invalid="true" @endif
                @if ($describedby) aria-describedby="{{ $describedby }}" @endif
                {{ $attributes->class('w-full resize-y rounded-md border border-input bg-transparent p-3 font-body text-lg') }}>{{ old($name, $value) }}</textarea>
        @else
            <input id="{{ $fieldId }}" name="{{ $name }}"
                @if ($password) type="password" x-bind:type="visible ? 'text' : 'password'"
            @else type="{{ $type }}" value="{{ old($name, $value) }}" @endif
                @if ($error) aria-invalid="true" @endif
                @if ($describedby) aria-describedby="{{ $describedby }}" @endif
                {{ $attributes->class([
                    'h-12 w-full min-w-0 rounded-none border-0 border-b border-input bg-transparent px-0 font-body text-lg outline-none placeholder:text-muted-foreground',
                    'focus-visible:border-foreground focus-visible:bg-accent/40 focus-visible:shadow-[0_1px_0_0_var(--foreground)]',
                    'aria-invalid:border-destructive aria-invalid:shadow-[0_1px_0_0_var(--destructive)]',
                    'pl-5' => $leading,
                    'pr-16' => $password,
                ]) }}>

            @if ($password)
                <div class="absolute inset-y-0 right-0 flex items-center">
                    <button type="button" x-on:click="visible = ! visible"
                        x-bind:aria-label="visible ? 'Hide password' : 'Show password'" aria-label="Show password"
                        class="flex min-h-11 items-center rounded-sm px-1 font-label text-xs font-bold tracking-[0.2em] text-muted-foreground uppercase hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
                        <span x-text="visible ? 'Hide' : 'Show'">Show</span>
                    </button>
                </div>
            @endif
        @endif
    </div>

    @if ($error)
        <p id="{{ $fieldId }}-error" role="alert" class="font-body text-base text-destructive">
            {{ $error }}</p>
    @elseif ($hint)
        <p id="{{ $fieldId }}-hint" class="font-body text-base text-muted-foreground">{{ $hint }}</p>
    @endif
</div>
