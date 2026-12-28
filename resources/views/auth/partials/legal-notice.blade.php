{{-- Terms and privacy policy next to the button that creates an account; nothing for pages that do not exist. --}}
@php($legalLinks = app(\App\Services\Instance\InstanceService::class)->legalLinks())
@if (isset($legalLinks['terms']) || isset($legalLinks['privacy']))
    <p class="mt-4 text-sm text-muted">
        @isset($legalLinks['terms'])
            {{ __('These apply when you create an account:') }}
            <a href="{{ $legalLinks['terms']['url'] }}" class="text-link" target="_blank" rel="noopener">{{ $legalLinks['terms']['label'] }}</a>.
        @endisset
        @isset($legalLinks['privacy'])
            {{ __('How we handle your data:') }}
            <a href="{{ $legalLinks['privacy']['url'] }}" class="text-link" target="_blank" rel="noopener">{{ $legalLinks['privacy']['label'] }}</a>.
        @endisset
    </p>
@endif
