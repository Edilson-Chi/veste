{{--
    A native checkbox with a label. The label is the slot, so it can hold links.
    Shows the validation error for this field underneath.
--}}
@props(['name', 'checked' => false])

@php
    $error = $errors->first($name);
@endphp

<div class="grid gap-1.5">
    <div class="flex items-start gap-3">
        <input type="checkbox" id="{{ $name }}" name="{{ $name }}" value="1" @checked(old($name, $checked))
            @if ($error) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
            class="mt-1 size-5 shrink-0 rounded-sm border-input accent-primary focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none">
        <label for="{{ $name }}" class="font-body text-lg leading-snug">{{ $slot }}</label>
    </div>

    @if ($error)
        <p id="{{ $name }}-error" role="alert" class="font-body text-base text-destructive">{{ $error }}</p>
    @endif
</div>
