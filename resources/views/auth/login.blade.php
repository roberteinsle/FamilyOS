<x-layouts.app :title="__('Sign in')">
    <div class="card mx-auto w-full max-w-md">
        <h1 class="text-2xl font-semibold">{{ __('Sign in') }}</h1>
        <p class="mt-2 text-muted">
            {{ $registration === 'open'
                ? __('Enter your email. We will send you a link to sign in or to create your account.')
                : __('Enter your email. We will send you a link to sign in.') }}
        </p>

        @if (session('status') === 'account-deleted')
            <x-notice type="success" class="mt-5">{{ __('Your account has been deleted.') }}</x-notice>
        @endif

        @if (session('status') === 'link-sent')
            <x-notice class="mt-5">
                {{ __('If an account or an invitation exists for this address, a link is on its way. Please check your inbox.') }}
            </x-notice>
        @endif

        <form method="POST" action="{{ route('login.send') }}" class="mt-6 space-y-4" novalidate data-busy="{{ __('Sending…') }}">
            @csrf
            <div>
                <label for="email" class="field-label">{{ __('Email') }}</label>
                <input id="email" name="email" type="email" autocomplete="email webauthn" required maxlength="255"
                       value="{{ old('email') }}" class="input" autofocus>
                @error('email')<p class="error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn-primary">{{ __('Send link') }}</button>
        </form>

        @if ($registration === 'open')
            @include('auth.partials.legal-notice')
        @endif

        <div data-passkey-supported data-passkey-scope hidden class="mt-4">
            <div class="my-4 flex items-center gap-3 text-xs uppercase tracking-wider text-muted">
                <span class="h-px flex-1 bg-line"></span>{{ __('or') }}<span class="h-px flex-1 bg-line"></span>
            </div>
            <button type="button" data-passkey-login class="btn-secondary">{{ __('Sign in with passkey') }}</button>
            @include('account.partials.passkey-error')
        </div>

        @if ($registration === 'invite')
            <p class="mt-6 text-sm text-muted">{{ __('No account yet?') }} <a href="{{ route('access-request.create') }}" class="text-link">{{ __('Request an invitation') }}</a></p>
        @elseif ($registration === 'closed')
            <p class="mt-6 text-sm text-muted">{{ __('Registration is by invitation only for now.') }}</p>
        @endif
    </div>
</x-layouts.app>
