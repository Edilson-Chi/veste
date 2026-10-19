<div class="space-y-6">
    <x-heading title="Delete account" description="Delete your account and all of its resources" />
    <div class="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10">
        <div class="space-y-0.5 text-red-600 dark:text-red-100"><p class="font-medium">Warning</p><p class="text-sm">Please proceed with caution, this cannot be undone.</p></div>
        <x-button type="button" variant="destructive" data-dialog-open="delete-account" data-test="delete-user-button">Delete account</x-button>
    </div>
    <dialog id="delete-account" aria-labelledby="delete-account-title" class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-lg rounded-lg border bg-background p-6 text-foreground shadow-lg backdrop:bg-black/50" @if($errors->has('password') && request()->routeIs('profile.edit')) data-open-on-load @endif>
        <form method="POST" action="{{ route('profile.destroy') }}" class="space-y-6">
            @csrf @method('DELETE')
            <h2 id="delete-account-title" class="text-lg font-semibold">Are you sure you want to delete your account?</h2>
            <p class="text-sm text-muted-foreground">Once your account is deleted, all of its resources and data will also be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.</p>
            <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
            <div class="flex justify-end gap-2"><x-button type="button" variant="secondary" data-dialog-close>Cancel</x-button><x-button variant="destructive" data-test="confirm-delete-user-button">Delete account</x-button></div>
        </form>
    </dialog>
</div>
