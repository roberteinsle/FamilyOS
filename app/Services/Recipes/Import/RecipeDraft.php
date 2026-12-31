<?php

namespace App\Services\Recipes\Import;

use App\Models\Recipe;
use App\Services\Recipes\RecipeService;

/**
 * Cuts whatever a web page or the AI delivered down to what the recipe form
 * accepts. Everything is plain text; the views escape it.
 *
 * @phpstan-type Draft array{title: string, description: string|null, category: string, portions: int, prep_minutes: int|null, ingredients: list<string>, steps: list<string>, tags: list<string>}
 */
final class RecipeDraft
{
    /**
     * @param  array<mixed>  $data
     * @return Draft|null null without a title or without any content
     */
    public static function fromArray(array $data): ?array
    {
        $title = self::text($data['title'] ?? null, 200);
        $ingredients = self::lines($data['ingredients'] ?? null, RecipeService::MAX_INGREDIENTS, 255);
        $steps = self::lines($data['steps'] ?? null, RecipeService::MAX_STEPS, 2000);

        if ($title === '' || ($ingredients === [] && $steps === [])) {
            return null;
        }

        $tags = array_filter(
            RecipeService::normalizeTags(array_map(fn (string $tag) => str_replace(',', ' ', $tag), self::lines($data['tags'] ?? null, 50, 200))),
            fn (string $tag) => mb_strlen($tag) <= RecipeService::MAX_TAG_LENGTH,
        );
        $category = $data['category'] ?? null;

        return [
            'title' => $title,
            'description' => self::text($data['description'] ?? null, 2000) ?: null,
            'category' => in_array($category, Recipe::CATEGORIES, true) ? $category : 'other',
            'portions' => self::number($data['portions'] ?? null, 100) ?? 4,
            'prep_minutes' => self::number($data['prep_minutes'] ?? null, 10000),
            'ingredients' => $ingredients,
            'steps' => $steps,
            'tags' => array_slice(array_values($tags), 0, RecipeService::MAX_TAGS),
        ];
    }

    private static function number(mixed $value, int $max): ?int
    {
        return is_numeric($value) && $value >= 1 && $value <= $max ? (int) $value : null;
    }

    /** One line of text without tags and control characters. */
    private static function text(mixed $value, int $max): string
    {
        if (! is_string($value)) {
            return '';
        }

        $value = html_entity_decode(strip_tags((string) preg_replace('/<br\s*\/?>/i', ' ', $value)), ENT_QUOTES | ENT_HTML5);

        return mb_substr(trim((string) preg_replace('/[\s\p{C}]+/u', ' ', mb_scrub($value))), 0, $max);
    }

    /** @return list<string> */
    private static function lines(mixed $values, int $maxLines, int $maxLength): array
    {
        $lines = array_map(fn (mixed $line) => self::text($line, $maxLength), is_array($values) ? array_values($values) : []);

        return array_slice(array_values(array_filter($lines, fn (string $line) => $line !== '')), 0, $maxLines);
    }
}
