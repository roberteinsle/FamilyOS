{{-- The link from the confirmation mail; only the button confirms (mail scanners open links). --}}
<x-layouts.app :title="__('Request an invitation')">
    <div class="card mx-auto w-full max-w-md">
        @if ($valid)
            <h1 class="text-2xl font-semibold">{{ __('Confirm your email address') }}</h1>
            <p class="mt-2 text-muted">{{ __('One tap is missing, then your request is on its way.') }}</p>

            <form method="POST" action="{{ route('access-request.confirm', $token) }}" class="mt-6" data-busy="{{ __('Sending…') }}">
                @csrf
                <button type="submit" class="btn-primary">{{ __('Confirm email address') }}</button>
            </form>
        @else
            <h1 class="text-2xl font-semibold">{{ __('This link is no longer valid') }}</h1>
            <p class="mt-2 text-muted">{{ __('It may have expired, or there is a newer email from us. Otherwise just send the form again.') }}</p>
            <a href="{{ route('access-request.create') }}" class="btn-primary mt-6">{{ __('Request an invitation') }}</a>
        @endif
    </div>
</x-layouts.app>
