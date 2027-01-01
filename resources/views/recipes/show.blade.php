@php($myStars = $recipe->starsBy($me))
<x-layouts.app :title="$recipe->title">
    @include('recipes.breadcrumb', ['current' => $recipe->title])

    @if (session('status') === 'recipe-saved')
        <x-toast>{{ __('Recipe saved.') }}</x-toast>
    @endif

    @if (session('shopping-added'))
        <x-toast>{{ trans_choice('{1} :count ingredient is on the shopping list.|[2,*] :count ingredients are on the shopping list.', session('shopping-added')) }} <a href="{{ route('shopping.index') }}#list" class="text-link">{{ __('Open list') }}</a></x-toast>
    @endif

    <article class="flex flex-col gap-6">
        <header>
            <h1 class="text-2xl font-semibold break-words">{{ $recipe->title }}</h1>
            <p class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-sm text-muted">
                <span>{{ $recipe->categoryLabel() }}</span>
                <span>{{ trans_choice('{1} :count portion|[2,*] :count portions', $recipe->portions) }}</span>
                @if ($recipe->prep_minutes)<span>{{ __(':count min', ['count' => $recipe->prep_minutes]) }}</span>@endif
                @include('recipes.stars', ['recipe' => $recipe])
                @if ($recipe->creator)<span>{{ __('by :name', ['name' => $recipe->creator->name]) }}</span>@endif
            </p>
            @if ($recipe->tags !== [])
                <ul class="mt-3 flex flex-wrap gap-2 print:hidden" aria-label="{{ __('Tags') }}">
                    @foreach ($recipe->tags as $tag)
                        <li><a href="{{ route('recipes.index', ['tag' => $tag]) }}" class="chip min-h-11">{{ $tag }}</a></li>
                    @endforeach
                </ul>
            @endif
        </header>

        @if ($recipe->image_id)
            <a href="{{ route('recipes.image', ['recipe' => $recipe, 'size' => 'full', 'v' => $recipe->image_id]) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-2xl border border-line">
                <img src="{{ route('recipes.image', ['recipe' => $recipe, 'size' => 'full', 'v' => $recipe->image_id]) }}" alt="{{ __('Photo of :title', ['title' => $recipe->title]) }}" class="max-h-96 w-full object-cover">
            </a>
            @if ($recipe->image_generated)<p class="text-sm text-muted">{{ __('Picture created by AI') }}</p>@endif
        @endif

        @if ($recipe->source_url)
            <a href="{{ $recipe->source_url }}" target="_blank" rel="noopener noreferrer nofollow" class="btn-secondary w-auto self-start">
                <svg class="mr-2 size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>
                <span>{{ __('Open the original') }} <span class="font-normal text-muted">({{ \Illuminate\Support\Str::after((string) parse_url($recipe->source_url, PHP_URL_HOST), 'www.') }})</span></span>
            </a>
        @endif

        @if ($recipe->description)
            <p class="break-words whitespace-pre-line">{{ \App\Support\Linkify::html($recipe->description) }}</p>
        @endif

        @if ($recipe->ingredients->isNotEmpty())
            <section class="card" aria-labelledby="ingredients-title">
                <h2 id="ingredients-title" class="text-lg font-semibold">{{ __('Ingredients') }}</h2>
                {{-- With a shopping list ($preselected !== null) every line can be ticked and one tap sends them there. --}}
                @if ($preselected !== null)
                    <form method="POST" action="{{ route('recipes.shop', $recipe) }}" data-busy="{{ __('Saving…') }}">
                        @csrf
                @endif
                <ul class="mt-2 divide-y divide-line">
                    @foreach ($recipe->ingredients as $ingredient)
                        <li>
                            <label class="flex min-h-11 items-center gap-3 py-2">
                                @if ($preselected !== null)
                                    <input type="checkbox" name="ingredient_ids[]" value="{{ $ingredient->id }}" class="size-6 shrink-0 accent-brand print:hidden" @checked(in_array($ingredient->id, $preselected, true))>
                                @endif
                                <span class="w-20 shrink-0 font-medium tabular-nums">{{ $ingredient->quantity() }}</span>
                                <span class="min-w-0 break-words">{{ $ingredient->name }}@if ($ingredient->note) <span class="text-muted">({{ $ingredient->note }})</span>@endif</span>
                            </label>
                        </li>
                    @endforeach
                </ul>
                @if ($preselected !== null)
                        @error('ingredient_ids')<p class="error" role="alert">{{ $message }}</p>@enderror
                        <button type="submit" class="btn-primary mt-3 print:hidden">{{ __('Add to shopping list') }}</button>
                        <p class="mt-2 text-sm text-muted print:hidden">{{ __('Untick what you already have at home.') }}</p>
                    </form>
                @endif
            </section>
        @endif

        @if ($recipe->steps !== [])
            <section class="card" aria-labelledby="steps-title">
                <h2 id="steps-title" class="text-lg font-semibold">{{ __('Preparation') }}</h2>
                <ol class="mt-3 flex flex-col gap-4">
                    @foreach ($recipe->steps as $step)
                        <li class="flex gap-3">
                            <span class="avatar shrink-0" aria-hidden="true">{{ $loop->iteration }}</span>
                            <p class="min-w-0 flex-1 break-words">{{ $step }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        <section class="card print:hidden" aria-labelledby="rating-title">
            <h2 id="rating-title" class="text-lg font-semibold">{{ __('Your rating') }}</h2>
            <form method="POST" action="{{ route('recipes.rate', $recipe) }}" class="mt-1 -ml-2 flex">
                @csrf
                @method('PUT')
                @for ($star = 1; $star <= 5; $star++)
                    {{-- Tapping the chosen star again removes the rating. --}}
                    <button type="submit" name="stars" value="{{ $myStars === $star ? 0 : $star }}" class="btn-icon text-brand" aria-pressed="{{ $myStars === $star ? 'true' : 'false' }}"
                            aria-label="{{ $myStars === $star ? __('Remove your rating') : trans_choice('{1} :count star|[2,*] :count stars', $star) }}">
                        <svg class="size-7" viewBox="0 0 24 24" fill="{{ $star <= (int) $myStars ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.7 5.8 6.3.8-4.6 4.4 1.2 6.3L12 17.2 6.4 20.3l1.2-6.3L3 9.6l6.3-.8z"/></svg>
                    </button>
                @endfor
            </form>
        </section>

        <div class="flex flex-wrap gap-3 print:hidden">
            @if ($mayChange)
                <a href="{{ route('recipes.edit', $recipe) }}" class="btn-secondary w-auto">{{ __('Edit') }}</a>
            @endif
            <button type="button" class="btn-secondary w-auto" data-print hidden>{{ __('Print') }}</button>
            @if ($mayChange)
                <form method="POST" action="{{ route('recipes.destroy', $recipe) }}"
                      data-confirm-title="{{ __('Delete recipe?') }}"
                      data-confirm-text="{{ __('":title" will be deleted for the whole family, including its photo and ratings.', ['title' => $recipe->title]) }}"
                      data-confirm-action="{{ __('Delete recipe') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-secondary w-auto text-danger">{{ __('Delete') }}</button>
                </form>
            @endif
        </div>
    </article>
</x-layouts.app>
