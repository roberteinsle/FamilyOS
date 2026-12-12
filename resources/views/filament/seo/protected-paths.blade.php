{{-- Paths that never get indexed (SeoSettings::protectedPaths), shown read-only. --}}
<div style="font-size: 0.875rem;">
    <p style="font-weight: 600;">{{ __('Always excluded (cannot be changed)') }}</p>
    <p style="color: #6b7280; margin-bottom: 0.25rem;">{{ __('Admin area, API, sign-in and every page of the app.') }}</p>
    <code style="font-size: 0.8rem;">{{ implode('  ', $paths) }}</code>
</div>
