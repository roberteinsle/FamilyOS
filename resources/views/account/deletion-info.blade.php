<x-layouts.app :title="__('Delete account')">
    <div class="card mx-auto w-full max-w-md">
        <h1 class="text-2xl font-semibold">{{ __('Delete account') }}</h1>
        <p class="mt-2">{{ __('You can delete your :app account and your family\'s data yourself at any time:', ['app' => config('app.name')]) }}</p>
        <ol class="mt-3 list-decimal space-y-1 pl-5">
            <li>{{ __('Sign in with your email address or passkey.') }}</li>
            <li>{{ __('Open the profile menu at the top right and choose "Your data".') }}</li>
            <li>{{ __('Delete your account, or as a parent the whole family.') }}</li>
        </ol>
        <p class="mt-3 text-sm text-muted">{{ __('Accounts are deleted right away. A deleted family is removed for good after :days days.', ['days' => \App\Models\Family::DELETION_GRACE_DAYS]) }}</p>
        <a href="{{ route('login') }}" class="btn-primary mt-6">{{ __('Sign in') }}</a>
    </div>
</x-layouts.app>
