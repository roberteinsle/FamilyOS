<x-layouts.app :title="__('Confirm it is you')">
    <div class="card mx-auto w-full max-w-md" data-passkey-scope>
        <h1 class="text-2xl font-semibold">{{ __('Confirm it is you') }}</h1>
        <p class="mt-2 text-muted">{{ __('For this step we need to make sure it is really you.') }}</p>

        @if (session('passkey_required'))
            <p class="mt-4 rounded-lg border border-line p-3 text-sm" role="status">{{ __('The admin area needs a passkey.') }}</p>
        @endif
        @if ($hasPasskeys)
            <div data-passkey-supported hidden class="mt-6">
                <button type="button" data-passkey-confirm class="btn-primary">{{ __('Confirm with passkey') }}</button>
                @include('account.partials.passkey-error')
            </div>
        @endif

        <form method="POST" action="{{ route('password.reauthenticate') }}" class="mt-4">
            @csrf
            <button type="submit" class="btn-secondary">{{ __('Sign in again') }}</button>
        </form>
    </div>
</x-layouts.app>
