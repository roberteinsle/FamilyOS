<x-layouts.app :title="__('Recipes')">
    <div class="flex items-center justify-between gap-3" data-recipe-list>
        <div class="min-w-0">
            <p class="text-sm text-muted">{{ $family->name }}</p>
            <h1 class="text-2xl font-semibold">{{ __('Recipes') }}</h1>
        </div>
        <a href="{{ route('recipes.create') }}" class="btn-add" title="{{ __('New recipe') }}">
            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            <span class="sr-only">{{ __('New recipe') }}</span>
        </a>
    </div>

    @if (session('status') === 'recipe-deleted')
        <x-toast>{{ __('Recipe deleted.') }}</x-toast>
    @endif

    @if ($recipes->isEmpty() && ! $filter->narrows())
        <section class="card">
            <h2 class="text-lg font-semibold">{{ __('No recipes yet') }}</h2>
            <p class="mt-1 text-muted">{{ __('Start with a favorite of your family. A title is enough, and a photo of a handwritten recipe works too.') }}</p>
            <a href="{{ route('recipes.create') }}" class="btn-primary mt-4">{{ __('Add the first recipe') }}</a>
            <a href="{{ route('recipes.import') }}" class="btn-secondary mt-3">{{ __('Import from a link, photo or text') }}</a>
        </section>
    @else
        <form method="GET" action="{{ route('recipes.index') }}" class="grid grid-cols-2 gap-3" role="search" data-auto-filter>
            @if ($filter->category)<input type="hidden" name="category" value="{{ $filter->category }}">@endif
            <div class="col-span-full">
                <label for="recipe-search" class="field-label">{{ __('Search recipes') }}</label>
                <input id="recipe-search" name="q" type="search" maxlength="{{ \App\Services\Recipes\RecipeFilter::MAX_SEARCH }}" class="input" placeholder="{{ __('Title or ingredient') }}" value="{{ $filter->search }}">
            </div>
            @if ($tags !== [])
                <div>
                    <label for="recipe-tag" class="field-label">{{ __('Tag') }}</label>
                    <select id="recipe-tag" name="tag" class="input">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($tags as $tag)
                            <option value="{{ $tag }}" @selected($filter->tag === $tag)>{{ $tag }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="recipe-sort" class="field-label">{{ __('Sort') }}</label>
                <select id="recipe-sort" name="sort" class="input">
                    @foreach (['newest' => __('Newest first'), 'stars' => __('Best rated first'), 'title' => __('A to Z')] as $value => $label)
                        <option value="{{ $value }}" @selected($filter->sort === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-full flex items-center gap-4" data-filter-actions>
                <button type="submit" class="btn-link py-2" data-filter-submit>{{ __('Apply') }}</button>
                @if ($filter->narrows() || $filter->sort !== 'newest')
                    <a href="{{ route('recipes.index') }}" class="btn-link py-2">{{ __('Reset') }}</a>
                @endif
            </div>
        </form>

        {{-- Only categories the family uses; search, tag and order stay as they are. --}}
        <nav aria-label="{{ __('Category') }}">
            <ul class="flex flex-wrap gap-2">
                @foreach ([null, ...$categories] as $category)
                    <li><a href="{{ route('recipes.index', array_filter(['category' => $category, 'q' => $filter->search, 'tag' => $filter->tag, 'sort' => $filter->sort === 'newest' ? null : $filter->sort])) }}" class="filter-chip" @if ($filter->category === $category) aria-current="true" @endif>{{ $category === null ? __('All') : \App\Models\Recipe::categoryLabels()[$category] }}</a></li>
                @endforeach
            </ul>
        </nav>

        @if ($recipes->isEmpty())
            <p class="card text-muted">{{ __('No recipe matches. Try another word or reset the filters.') }}</p>
        @else
            <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                @foreach ($recipes as $recipe)
                    <li>
                        <a href="{{ route('recipes.show', $recipe) }}" class="recipe-card">
                            @if ($recipe->image_id)
                                <span class="photo-frame"><img src="{{ route('recipes.image', ['recipe' => $recipe, 'size' => 'thumb', 'v' => $recipe->image_id]) }}" alt="" loading="lazy" class="aspect-4/3 w-full object-cover"></span>
                            @else
                                <span class="flex aspect-4/3 w-full items-center justify-center bg-brand-soft text-brand" aria-hidden="true">@include('modules.recipes.icon')</span>
                            @endif
                            <span class="block p-3">
                                <span class="block font-semibold break-words hyphens-auto">{{ $recipe->title }}</span>
                                <span class="mt-0.5 flex flex-wrap gap-x-2 text-sm text-muted">
                                    <span>{{ $recipe->categoryLabel() }}</span>
                                    @include('recipes.stars', ['recipe' => $recipe])
                                </span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($recipes->hasPages())
                <nav class="flex items-center justify-between gap-3" aria-label="{{ __('Pages') }}">
                    @if ($recipes->previousPageUrl())<a href="{{ $recipes->previousPageUrl() }}" class="btn-secondary w-auto" rel="prev">{{ __('Back') }}</a>@else<span></span>@endif
                    <span class="text-sm text-muted">{{ __('Page :page of :pages', ['page' => $recipes->currentPage(), 'pages' => $recipes->lastPage()]) }}</span>
                    @if ($recipes->nextPageUrl())<a href="{{ $recipes->nextPageUrl() }}" class="btn-secondary w-auto" rel="next">{{ __('Next') }}</a>@else<span></span>@endif
                </nav>
            @endif
        @endif
    @endif
</x-layouts.app>
