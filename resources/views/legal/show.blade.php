<x-layouts.app :title="$title">
    <article class="card">
        <h1 class="text-2xl font-semibold">{{ $title }}</h1>
        @if ($fallback)
            <p class="mt-2 text-sm text-muted">{{ __('This page is not available in your language yet.') }}</p>
        @endif
        {{-- Markdown from the admin area, rendered with raw HTML escaped (InstanceService::render). --}}
        <div class="legal-text mt-4">{!! $html !!}</div>
        <p class="mt-6 text-sm text-muted">{{ __('Last updated: :date', ['date' => $updatedAt->timezone('Europe/Berlin')->isoFormat('LL')]) }}</p>
    </article>
</x-layouts.app>
