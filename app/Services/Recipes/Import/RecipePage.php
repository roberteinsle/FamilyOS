<?php

namespace App\Services\Recipes\Import;

use DOMDocument;
use DOMElement;
use DOMXPath;
use GuzzleHttp\Psr7\Exception\MalformedUriException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;

/**
 * Reads the HTML of a recipe page. Most recipe sites describe the recipe for
 * search engines (schema.org/Recipe as JSON-LD); that needs no AI.
 *
 * @phpstan-import-type Draft from RecipeDraft
 */
final class RecipePage
{
    private const MAX_TEXT = 20000;

    private DOMXPath $xpath;

    public function __construct(string $html)
    {
        $document = new DOMDocument;
        // The declaration makes libxml read the page as UTF-8. No network access, no entities.
        @$document->loadHTML('<?xml encoding="UTF-8">'.mb_scrub($html), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $this->xpath = new DOMXPath($document);
    }

    /** @return Draft|null the recipe the page declares itself */
    public function declaredRecipe(): ?array
    {
        foreach ($this->xpath->query('//script[@type="application/ld+json"]') ?: [] as $script) {
            $recipe = self::findRecipe(json_decode(trim($script->textContent), true), 0);
            if ($recipe === null) {
                continue;
            }

            $keywords = $recipe['keywords'] ?? [];
            $draft = RecipeDraft::fromArray([
                'title' => $recipe['name'] ?? null,
                'description' => $recipe['description'] ?? null,
                'portions' => self::firstNumber($recipe['recipeYield'] ?? null),
                'prep_minutes' => self::minutes($recipe['totalTime'] ?? null)
                    ?? ((self::minutes($recipe['prepTime'] ?? null) ?? 0) + (self::minutes($recipe['cookTime'] ?? null) ?? 0) ?: null),
                'ingredients' => $recipe['recipeIngredient'] ?? $recipe['ingredients'] ?? null,
                'steps' => self::steps($recipe['recipeInstructions'] ?? null),
                'tags' => array_slice(is_string($keywords) ? explode(',', $keywords) : (array) $keywords, 0, 5),
            ]);

            // Both parts or it is not worth more than the page text.
            if ($draft !== null && $draft['ingredients'] !== [] && $draft['steps'] !== []) {
                return $draft;
            }
        }

        return null;
    }

    /**
     * Pictures of the dish, best first: from the recipe data, then the link preview.
     *
     * @return list<string> absolute addresses, untrusted
     */
    public function images(string $pageUrl): array
    {
        $images = [];
        foreach ($this->xpath->query('//script[@type="application/ld+json"]') ?: [] as $script) {
            $image = self::findRecipe(json_decode(trim($script->textContent), true), 0)['image'] ?? null;
            foreach (is_array($image) && array_is_list($image) ? $image : [$image] as $one) {
                $images[] = is_array($one) ? ($one['url'] ?? $one['contentUrl'] ?? null) : $one;
            }
        }
        $meta = $this->xpath->query("//meta[@property='og:image' or @name='og:image' or @name='twitter:image']/@content");
        foreach ($meta ?: [] as $content) {
            $images[] = $content->nodeValue;
        }

        $absolute = [];
        foreach ($images as $image) {
            try {
                if (is_string($image) && trim($image) !== '') {
                    $absolute[] = (string) UriResolver::resolve(new Uri($pageUrl), new Uri(trim($image)));
                }
            } catch (MalformedUriException) {
                // Not an address: the next one may be.
            }
        }

        return array_values(array_unique($absolute));
    }

    /** Title, preview description and visible text, for the AI. */
    public function text(): string
    {
        $parts = [];
        foreach (['og:title', 'og:description', 'description'] as $name) {
            $meta = $this->xpath->query("//meta[@property='{$name}' or @name='{$name}']/@content");
            $parts[] = trim((string) ($meta ? $meta->item(0)?->nodeValue : ''));
        }

        foreach ($this->xpath->query('//script|//style|//noscript|//nav|//footer|//svg|//template') ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $node->remove();
            }
        }
        foreach ($this->xpath->query('//body//text()[normalize-space()]') ?: [] as $node) {
            $parts[] = trim((string) preg_replace('/\s+/u', ' ', $node->textContent));
        }

        return mb_substr(implode("\n", array_unique(array_filter($parts))), 0, self::MAX_TEXT);
    }

    /** @return array<mixed>|null */
    private static function findRecipe(mixed $data, int $depth): ?array
    {
        if (! is_array($data) || $depth > 5) {
            return null;
        }
        if (in_array('Recipe', (array) ($data['@type'] ?? []), true)) {
            return $data;
        }
        foreach (array_is_list($data) ? $data : [$data['@graph'] ?? null, $data['mainEntity'] ?? null] as $child) {
            if (($recipe = self::findRecipe($child, $depth + 1)) !== null) {
                return $recipe;
            }
        }

        return null;
    }

    /**
     * Text, a list of texts, HowToStep objects or sections of them.
     *
     * @return list<string>
     */
    private static function steps(mixed $steps, int $depth = 0): array
    {
        if (is_string($steps)) {
            return preg_split('~\R+|</(?:p|li)>|<br\s*/?>~i', $steps) ?: [];
        }
        if (! is_array($steps) || $depth > 4) {
            return [];
        }
        if (array_is_list($steps)) {
            return array_merge([], ...array_map(fn (mixed $step) => self::steps($step, $depth + 1), $steps));
        }

        return isset($steps['itemListElement'])
            ? self::steps($steps['itemListElement'], $depth + 1)
            : array_filter([$steps['text'] ?? $steps['name'] ?? null], is_string(...));
    }

    /** "PT1H30M" → 90 */
    private static function minutes(mixed $duration): ?int
    {
        if (! is_string($duration) || ! preg_match('/^P(?:(\d{1,3})D)?(?:T(?:(\d{1,4})H)?(?:(\d{1,5})M)?(?:[\d.]+S)?)?$/', trim($duration), $match)) {
            return null;
        }

        return ((int) ($match[1] ?? 0) * 1440 + (int) ($match[2] ?? 0) * 60 + (int) ($match[3] ?? 0)) ?: null;
    }

    /** "4 servings", 4 or ["4", "4 servings"] */
    private static function firstNumber(mixed $value): ?int
    {
        $value = is_array($value) ? reset($value) : $value;

        return is_scalar($value) && preg_match('/\d{1,3}/', (string) $value, $match) ? (int) $match[0] : null;
    }
}
