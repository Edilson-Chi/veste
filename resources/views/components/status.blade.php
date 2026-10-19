@if (session('status'))
    <p role="status" class="mb-4 text-sm font-medium text-green-600">{{ session('status') === 'verification-link-sent' ? 'A new verification link has been sent to your email address.' : session('status') }}</p>
@endif
