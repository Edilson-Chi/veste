@extends('layouts.settings')
@section('title', 'Appearance settings')
@section('settings')
<div class="space-y-6">
    <x-heading title="Appearance settings" description="Update the appearance settings for your account" />
    <div class="inline-flex gap-1 rounded-lg bg-neutral-100 p-1 dark:bg-neutral-800" role="group" aria-label="Appearance">
        @foreach(['light' => 'Light', 'dark' => 'Dark', 'system' => 'System'] as $value => $label)
            <button type="button" data-appearance-choice="{{ $value }}" aria-pressed="{{ ($appearance ?? 'system') === $value ? 'true' : 'false' }}" class="flex items-center rounded-md px-3.5 py-1.5 text-sm text-neutral-500 transition-colors hover:bg-neutral-200/60 aria-pressed:bg-white aria-pressed:text-black aria-pressed:shadow-xs dark:text-neutral-400 dark:aria-pressed:bg-neutral-700 dark:aria-pressed:text-neutral-100">{{ $label }}</button>
        @endforeach
    </div>
</div>
@endsection
