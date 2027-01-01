<?php

namespace App\Services\Shopping;

/**
 * Common groceries in every UI language (resources/data/shopping-catalog.php),
 * so a new family can tap instead of type. A family's own products win.
 */
class ShoppingCatalog
{
    /** @var array{shops: array<string, list<string>>, staples: list<string>, products: list<array{0: string, 1: bool, en: string, de: string, fr: string, es: string}>}|null */
    private static ?array $data = null;

    /** Names are compared without regard to upper and lower case. */
    public static function key(string $name): string
    {
        return mb_strtolower($name);
    }

    /** @return list<string> shops to offer before a family has used its own */
    public function shops(): array
    {
        return $this->data()['shops'][app()->getLocale()] ?? $this->data()['shops']['en'];
    }

    /**
     * The catalog in the current language without the products the family already has in any language.
     *
     * @param  list<string>  $knownKeys
     * @return list<array{name: string, category: string, starter: bool}>
     */
    public function without(array $knownKeys): array
    {
        $entries = $this->data()['products'];
        foreach ($knownKeys as $key) {
            unset($entries[$this->find($key)]);
        }
        $locale = app()->getLocale();

        return array_map(fn (array $entry) => ['name' => $entry[$locale] ?? $entry['en'], 'category' => $entry[0], 'starter' => $entry[1]], array_values($entries));
    }

    /** Whether the product is on the short list for families the app does not know yet. */
    public function isStarter(string $name): bool
    {
        return $this->data()['products'][$this->find(self::key($name))][1] ?? false;
    }

    /** Something nearly every kitchen has, like salt: not worth a place on the list for one recipe. */
    public function isStaple(string $name): bool
    {
        return in_array(self::key($name), $this->data()['staples'], true);
    }

    /** Category of a name: the catalog's own, or that of a product it starts or ends with ("Hafermilch" → Milch, "lait d'avoine" → lait). */
    public function categoryOf(string $name): string
    {
        $key = self::key($name);
        $exact = $this->find($key);
        if ($exact >= 0) {
            return $this->data()['products'][$exact][0];
        }

        $longest = 3; // Shorter names such as "Eis" end too many words.
        $category = 'other';
        foreach ($this->data()['products'] as $entry) {
            $known = self::key($entry[app()->getLocale()] ?? $entry['en']);
            if (mb_strlen($known) > $longest && (str_ends_with($key, $known) || str_starts_with($key, $known.' '))) {
                $longest = mb_strlen($known);
                $category = $entry[0];
            }
        }

        return $category;
    }

    /** Position of a name in the catalog or -1. The current language wins: "Pommes" are chips in German and apples in French. */
    private function find(string $key): int
    {
        foreach (array_unique([app()->getLocale(), ...array_keys(config('familyos.locales'))]) as $locale) {
            foreach ($this->data()['products'] as $position => $entry) {
                if (self::key($entry[$locale] ?? $entry['en']) === $key) {
                    return $position;
                }
            }
        }

        return -1;
    }

    /** @return array{shops: array<string, list<string>>, staples: list<string>, products: list<array{0: string, 1: bool, en: string, de: string, fr: string, es: string}>} */
    private function data(): array
    {
        return self::$data ??= require resource_path('data/shopping-catalog.php');
    }
}
