<?php

namespace App\Services\Recipes;

use App\Models\Recipe;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/**
 * Search, filter and sort for the recipe page and GET /api/recipes. Only
 * values from fixed lists reach ORDER BY; everything else is a bound value.
 */
final class RecipeFilter
{
    public const SORTS = ['newest', 'stars', 'title'];

    public const MAX_SEARCH = 100;

    public function __construct(
        public readonly ?string $search = null,
        public readonly ?string $category = null,
        public readonly ?string $tag = null,
        public readonly string $sort = 'newest',
    ) {}

    /**
     * Validation rules for the query string.
     *
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'q' => ['sometimes', 'nullable', 'string', 'max:'.self::MAX_SEARCH],
            'category' => ['sometimes', 'nullable', Rule::in(Recipe::CATEGORIES)],
            'tag' => ['sometimes', 'nullable', 'string', 'max:'.RecipeService::MAX_TAG_LENGTH],
            'sort' => ['sometimes', 'nullable', Rule::in(self::SORTS)],
        ];
    }

    /**
     * @param  array<string, mixed>  $data  validated against rules()
     */
    public static function fromArray(array $data): self
    {
        $text = fn (string $key): ?string => is_string($data[$key] ?? null) && trim($data[$key]) !== '' ? trim($data[$key]) : null;

        return new self($text('q'), $text('category'), $text('tag'), $text('sort') ?? 'newest');
    }

    /** Whether search or a filter narrows the list (the sort order does not count). */
    public function narrows(): bool
    {
        return $this->search !== null || $this->category !== null || $this->tag !== null;
    }

    /**
     * @param  Builder<Recipe>  $query
     * @return Builder<Recipe>
     */
    public function apply(Builder $query): Builder
    {
        // Every word has to appear somewhere in the recipe: "chicken rice" finds both ingredients.
        foreach (preg_split('/\s+/u', (string) $this->search, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $pattern = '%'.addcslashes($word, '\\%_').'%';
            $query->where(fn (Builder $q) => $q->where('title', 'ilike', $pattern)
                ->orWhere('description', 'ilike', $pattern)
                ->orWhereRaw('tags::text ilike ?', [$pattern])
                ->orWhereHas('ingredients', fn (Builder $ingredient) => $ingredient->where('name', 'ilike', $pattern)));
        }

        if ($this->category !== null) {
            $query->where('category', $this->category);
        }

        if ($this->tag !== null) {
            $query->whereJsonContains('tags', mb_strtolower($this->tag));
        }

        return match ($this->sort) {
            'title' => $query->orderByRaw('lower(title)')->orderBy('id'),
            'stars' => $query->withAvg('raters as stars_average', 'recipe_ratings.stars')
                ->orderByRaw('stars_average desc nulls last')->orderByRaw('lower(title)')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderBy('id'),
        };
    }
}
