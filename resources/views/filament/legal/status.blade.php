{{-- Which legal pages exist (LegalSettingsPage). --}}
<div style="font-size: 0.875rem;">
    <div style="font-weight: 600; margin-bottom: 0.25rem;">{{ __('Generated pages') }}</div>
    <ul style="list-style: none; padding: 0; margin: 0;">
        @foreach ($pages as $page)
            <li style="margin-top: 0.25rem;">
                @if ($page['locales'])
                    <a href="{{ $page['url'] }}" target="_blank" rel="noopener" style="text-decoration: underline;">{{ $page['label'] }}</a>
                    · {{ strtoupper(implode(', ', $page['locales'])) }} · {{ __('Last updated: :date', ['date' => $page['updated_at']]) }}
                @else
                    {{ $page['label'] }} · {{ __('Not generated yet') }}
                @endif
            </li>
        @endforeach
    </ul>
</div>
