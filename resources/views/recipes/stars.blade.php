{{-- Average stars of a recipe as text with a symbol; nothing without a rating. --}}
@if (($average = $recipe->averageStars()) !== null)
    @php($number = \App\Services\Recipes\IngredientText::formatNumber($average))
    <span><span aria-hidden="true">★ {{ $number }}</span><span class="sr-only">{{ __(':stars of 5 stars', ['stars' => $number]) }}</span></span>
@endif
