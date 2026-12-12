<x-layouts.app :title="__('Passkey')">
    <div class="card mx-auto w-full max-w-md" data-passkey-scope>
        <h1 class="text-2xl font-semibold">{{ __('Sign in faster next time') }}</h1>
        <p class="mt-2 text-muted">{{ __('With a passkey you sign in with your fingerprint, face or device PIN – no email needed. It is also safer.') }}</p>

        @if (session('passkey_required'))
            <p class="mt-4 rounded-lg border border-line p-3 text-sm" role="status">{{ __('The admin area needs a passkey.') }}</p>
        @endif
        <div data-passkey-supported hidden class="mt-6 space-y-3">
            <label for="passkey-name" class="field-label">{{ __('Name for this device') }}</label>
            <input id="passkey-name" type="text" maxlength="100" data-passkey-name class="input" placeholder="{{ __('My phone') }}">
            <button type="button" data-passkey-register data-next="{{ $next }}" class="btn-primary">{{ __('Set up passkey') }}</button>
            @include('account.partials.passkey-error')
        </div>

        <form method="POST" action="{{ route('account.passkey-prompt.dismiss') }}" class="mt-3">
            @csrf
            <button type="submit" class="btn-secondary">{{ __('Not now') }}</button>
        </form>
    </div>
</x-layouts.app>
