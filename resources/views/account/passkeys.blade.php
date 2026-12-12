<x-layouts.app :title="__('Passkeys')">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Passkeys') }}</h1>
        <p class="mt-1 text-muted">{{ __('Sign in with your fingerprint, face or device PIN. Add a passkey on every device you use.') }}</p>
    </div>

    <section class="card">
        <h2 class="text-lg font-semibold">{{ __('Your passkeys') }}</h2>
        @if ($passkeys->isEmpty())
            <p class="mt-3 text-muted">{{ __('No passkey yet.') }}</p>
        @else
            <ul class="mt-3 divide-y divide-line">
                @foreach ($passkeys as $passkey)
                    <li class="py-3">
                        <p class="font-medium">{{ $passkey->name }}</p>
                        <p class="text-sm text-muted">
                            {{ __('added :date', ['date' => $passkey->created_at?->timezone('Europe/Berlin')->locale(app()->getLocale())->isoFormat('ll')]) }}
                            ·
                            @if ($passkey->last_used_at)
                                {{ __('last used :date', ['date' => $passkey->last_used_at->timezone('Europe/Berlin')->locale(app()->getLocale())->isoFormat('ll')]) }}
                            @else
                                {{ __('never used') }}
                            @endif
                        </p>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="card" data-passkey-scope>
        <h2 class="text-lg font-semibold">{{ __('Add passkey') }}</h2>
        <div data-passkey-supported hidden class="mt-3 space-y-3">
            <label for="passkey-name" class="field-label">{{ __('Name for this device') }}</label>
            <input id="passkey-name" type="text" maxlength="100" data-passkey-name class="input" placeholder="{{ __('My phone') }}">
            <button type="button" data-passkey-register data-next="{{ route('account.passkeys') }}" class="btn-primary">{{ __('Set up passkey') }}</button>
            @include('account.partials.passkey-error')
        </div>
        <noscript><p class="mt-3 text-muted">{{ __('Setting up a passkey needs JavaScript.') }}</p></noscript>
    </section>
</x-layouts.app>
