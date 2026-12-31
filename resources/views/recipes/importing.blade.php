<x-layouts.app :title="__('Reading the recipe…')">
    @include('recipes.breadcrumb', ['current' => __('Import a recipe')])

    <section class="card text-center" role="status">
        <svg class="mx-auto size-10 text-brand motion-safe:animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9"/></svg>
        <h1 class="mt-4 text-2xl font-semibold">{{ __('Reading the recipe…') }}</h1>
        <p class="mt-2 text-muted">{{ __('This can take up to a minute. The page continues by itself.') }}</p>
        <p class="mt-1 text-sm text-muted">{{ __('You can also close it. The recipe then waits for you under "Import a recipe".') }}</p>
        <a href="{{ route('recipes.import') }}" class="btn-secondary mt-5">{{ __('Back') }}</a>
    </section>
</x-layouts.app>
