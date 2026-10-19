@props(['name', 'label', 'type' => 'text', 'value' => null, 'autocomplete' => null])
<div class="grid gap-2">
    <label for="{{ $name }}" class="text-sm leading-none font-medium">{{ $label }}</label>
    <div class="relative">
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if($type !== 'password') value="{{ old($name, $value) }}" @endif @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" @if($errors->has($name)) aria-describedby="{{ $name }}-error" @endif {{ $attributes->class(['flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm', 'pr-16' => $type === 'password']) }}>
        @if($type === 'password')<button type="button" data-password-toggle="{{ $name }}" aria-label="Show {{ strtolower($label) }}" aria-pressed="false" class="absolute inset-y-0 right-0 px-3 text-xs text-muted-foreground">Show</button>@endif
    </div>
    @error($name)<p id="{{ $name }}-error" class="text-sm text-destructive">{{ $message }}</p>@enderror
</div>
