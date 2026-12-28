<x-layouts.app :title="__('Sign in')">
    <div class="card mx-auto w-full max-w-md">
        <h1 class="text-2xl font-semibold">{{ $createsAccount ? __('Create your account') : __('Sign in') }}</h1>
        <p class="mt-2 text-muted">{{ __('Please confirm to continue.') }}</p>

        <form method="POST" action="{{ route('magic-link.consume', $token) }}" class="mt-6 space-y-4" data-busy="{{ __('One moment…') }}">
            @csrf
            @if ($needsAgeConfirmation)
                <div>
                    <label class="flex min-h-11 items-center gap-3">
                        <input type="checkbox" name="age_confirmed" value="1" required class="size-5 shrink-0 accent-brand"
                               aria-describedby="age-hint @error('age_confirmed') age-error @enderror" @error('age_confirmed') aria-invalid="true" @enderror>
                        {{ __('I am at least :age years old.', ['age' => config('familyos.minimum_age')]) }}
                    </label>
                    @error('age_confirmed')<p id="age-error" class="error" role="alert">{{ $message }}</p>@enderror
                    <p id="age-hint" class="mt-1 text-sm text-muted">{{ __('Younger? Ask a parent to create the family and invite you.') }}</p>
                </div>
            @endif
            <button type="submit" class="btn-primary">{{ $createsAccount ? __('Create account') : __('Sign in') }}</button>
        </form>

        @if ($createsAccount)
            @include('auth.partials.legal-notice')
        @endif
    </div>
</x-layouts.app>
