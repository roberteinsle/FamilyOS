{{-- Links to the files as crawlers see them (SeoSettingsPage). --}}
<div style="font-size: 0.875rem;">
    <span style="font-weight: 600;">{{ __('Live files') }}:</span>
    @foreach ($files as $name => $url)
        <a href="{{ $url }}" target="_blank" rel="noopener" style="text-decoration: underline; margin-left: 0.75rem;">{{ $name }}</a>
    @endforeach
</div>
