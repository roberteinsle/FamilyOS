<x-layouts.app :title="__('Passkeys')">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Passkeys') }}</h1>
        <p class="mt-1 text-muted">{{ __('Sign in with your fingerprint, face or device PIN. Add a passkey on every device you use.') }}</p>
    </div>

    @if (session('status') === 'app-signed-out')
        <p class="notice" role="status">{{ __('The app is signed out.') }}</p>
    @endif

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

    @if ($apps->isNotEmpty())
        <section class="card">
            <h2 class="text-lg font-semibold">{{ __('Phones with the app') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('Lost a phone? Sign it out here.') }}</p>
            <ul class="mt-3 divide-y divide-line">
                @foreach ($apps as $app)
                    <li class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="font-medium break-words">{{ $app->name }}</p>
                            <p class="text-sm text-muted">{{ __('last used :date', ['date' => ($app->last_used_at ?? $app->created_at)?->timezone('Europe/Berlin')->locale(app()->getLocale())->isoFormat('ll')]) }}</p>
                        </div>
                        <form method="POST" action="{{ route('account.apps.destroy', $app->id) }}"
                              data-confirm-title="{{ __('Sign out :name?', ['name' => $app->name]) }}"
                              data-confirm-text="{{ __('The app on this phone has to sign in again. Your family\'s data stays.') }}"
                              data-confirm-action="{{ __('Sign out phone') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-link text-danger">{{ __('Sign out phone') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.app>
