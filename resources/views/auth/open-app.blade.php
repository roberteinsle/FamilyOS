<x-layouts.app :title="__('Sign in')">
    <div class="card mx-auto w-full max-w-md">
        <h1 class="text-2xl font-semibold">{{ __('Sign in to the app') }}</h1>
        <p class="mt-2 text-muted">{{ __('Tap the button on the phone where you entered your email address.') }}</p>
        <a href="{{ $appUrl }}" class="btn-primary mt-6">{{ __('Open the app') }}</a>
        <p class="mt-6 text-sm text-muted">{{ __('The app does not open, or you are on another device?') }}</p>
        <a href="{{ route('magic-link.show', $token) }}" class="btn-secondary mt-2">{{ __('Continue in the browser') }}</a>
    </div>
</x-layouts.app>
