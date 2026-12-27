<x-layouts.app :title="__('Sign in')">
    <div class="card mx-auto w-full max-w-md">
        <h1 class="text-2xl font-semibold">{{ $createsAccount ? __('Create your account') : __('Sign in') }}</h1>
        <p class="mt-2 text-muted">{{ __('Please confirm to continue.') }}</p>

        <form method="POST" action="{{ route('magic-link.consume', $token) }}" class="mt-6" data-busy="{{ __('One moment…') }}">
            @csrf
            <button type="submit" class="btn-primary">{{ $createsAccount ? __('Create account') : __('Sign in') }}</button>
        </form>
    </div>
</x-layouts.app>
