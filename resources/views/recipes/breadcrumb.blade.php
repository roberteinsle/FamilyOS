{{-- Phone: one clear way back. Larger screens: the whole path. The list link returns to the same filter and place (resources/js/recipes.js). --}}
@php($parent = array_key_last($crumbs ?? []))
<a href="{{ $parent ?? route('recipes.index') }}" class="btn-secondary w-auto self-start pl-3 sm:hidden print:hidden" @if ($parent === null) data-recipes-back @endif>
    <svg class="mr-1 size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
    {{ $parent === null ? __('Back to the recipes') : __('Back to the recipe') }}
</a>
<nav class="hidden min-w-0 items-center gap-2 text-sm sm:flex print:hidden" aria-label="{{ __('Breadcrumb') }}">
    <a href="{{ route('recipes.index') }}" class="btn-link py-2" data-recipes-back>{{ __('Recipes') }}</a>
    @foreach ($crumbs ?? [] as $url => $label)
        <span class="text-muted" aria-hidden="true">›</span>
        <a href="{{ $url }}" class="btn-link truncate py-2">{{ $label }}</a>
    @endforeach
    <span class="text-muted" aria-hidden="true">›</span>
    <span class="truncate text-muted" aria-current="page">{{ $current }}</span>
</nav>
