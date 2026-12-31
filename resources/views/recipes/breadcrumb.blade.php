<nav class="flex min-w-0 items-center gap-2 text-sm print:hidden" aria-label="{{ __('Breadcrumb') }}">
    <a href="{{ route('recipes.index') }}" class="btn-link py-2">{{ __('Recipes') }}</a>
    @foreach ($crumbs ?? [] as $url => $label)
        <span class="text-muted" aria-hidden="true">›</span>
        <a href="{{ $url }}" class="btn-link truncate py-2">{{ $label }}</a>
    @endforeach
    <span class="text-muted" aria-hidden="true">›</span>
    <span class="truncate text-muted" aria-current="page">{{ $current }}</span>
</nav>
