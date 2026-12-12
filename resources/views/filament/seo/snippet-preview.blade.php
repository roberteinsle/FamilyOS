{{-- Search result preview for one language (SeoSettingsPage). Inline styles: the panel has no own theme build. --}}
<div style="border: 1px solid rgb(0 0 0 / 0.1); border-radius: 0.75rem; padding: 1rem; font-family: Arial, sans-serif; max-width: 600px;">
    <p style="font-size: 0.75rem; color: #6b7280; margin-bottom: 0.25rem;">{{ __('Preview in search results') }}</p>
    <p style="font-size: 0.875rem; color: #202124; overflow-wrap: anywhere;">{{ $url }}</p>
    <p style="font-size: 1.25rem; line-height: 1.3; color: #1a0dab; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ \Illuminate\Support\Str::limit($title, 60) }}</p>
    <p style="font-size: 0.875rem; line-height: 1.5; color: #4d5156;">{{ \Illuminate\Support\Str::limit($description, 160) }}</p>
    @unless ($indexed)
        <p style="font-size: 0.75rem; color: #b91c1c; margin-top: 0.5rem;">{{ __('This language is not indexed (see Sitemap).') }}</p>
    @endunless
</div>
