<?php

namespace App\Services\Recipes;

/**
 * Reads ingredient lines the way people write or paste them ("500g flour",
 * "1 1/2 TL Salz", "1–2 Eier (Größe M)") and writes amounts back. A line that
 * does not start with an amount is kept as it is, so nothing gets lost.
 *
 * @phpstan-type Ingredient array{amount: string|null, amount_max: string|null, unit: string|null, name: string, note: string|null}
 */
final class IngredientText
{
    private const FRACTIONS = ['½' => 0.5, '¼' => 0.25, '¾' => 0.75, '⅓' => 0.33, '⅔' => 0.67, '⅛' => 0.13];

    /** Largest amount decimal(10,2) can hold. */
    public const MAX_AMOUNT = 99999999;

    /** Units of the four UI languages, lower case and without a trailing dot. */
    private const UNITS = [
        'g', 'kg', 'mg', 'l', 'dl', 'cl', 'ml', 'cm', 'liter', 'litre', 'litres', 'litro', 'litros', 'gramm', 'gram', 'grams',
        // English
        'tsp', 'teaspoon', 'teaspoons', 'tbsp', 'tablespoon', 'tablespoons', 'cup', 'cups', 'oz', 'lb', 'lbs', 'pinch', 'pinches', 'clove', 'cloves',
        'can', 'cans', 'tin', 'tins', 'bunch', 'bunches', 'slice', 'slices', 'piece', 'pieces', 'pack', 'packs', 'jar', 'jars', 'handful', 'handfuls', 'sprig', 'sprigs',
        // German
        'tl', 'teelöffel', 'el', 'esslöffel', 'tasse', 'tassen', 'prise', 'prisen', 'zehe', 'zehen', 'dose', 'dosen', 'bund', 'scheibe', 'scheiben',
        'stück', 'stk', 'st', 'pck', 'pkg', 'packung', 'packungen', 'päckchen', 'glas', 'gläser', 'becher', 'handvoll', 'zweig', 'zweige', 'stange', 'stangen',
        'würfel', 'msp', 'messerspitze', 'blatt', 'blätter', 'kopf', 'köpfe', 'tropfen', 'spritzer', 'beutel', 'flasche', 'flaschen',
        // French
        'cs', 'cc', 'càs', 'càc', 'pincée', 'pincées', 'gousse', 'gousses', 'boîte', 'boîtes', 'tranche', 'tranches', 'sachet', 'sachets', 'botte', 'bottes',
        'verre', 'verres', 'pot', 'pots', 'poignée', 'poignées', 'morceau', 'morceaux', 'feuille', 'feuilles', 'branche', 'branches',
        // Spanish
        'cda', 'cdas', 'cdta', 'cdtas', 'cucharada', 'cucharadas', 'cucharadita', 'cucharaditas', 'taza', 'tazas', 'pizca', 'pizcas', 'diente', 'dientes',
        'lata', 'latas', 'manojo', 'manojos', 'loncha', 'lonchas', 'rebanada', 'rebanadas', 'sobre', 'sobres', 'vaso', 'vasos', 'trozo', 'trozos', 'hoja', 'hojas', 'puñado', 'puñados',
    ];

    /**
     * Non-empty lines without bullets ("- ", "• ").
     *
     * @return list<string>
     */
    public static function lines(string $text): array
    {
        $lines = array_map(
            fn (string $line) => trim((string) preg_replace('/^\s*[-–•*·]\s+/u', '', $line)),
            preg_split('/\R/u', $text) ?: [],
        );

        return array_values(array_filter($lines, fn (string $line) => $line !== ''));
    }

    /** @return Ingredient */
    public static function parse(string $line): array
    {
        $line = trim((string) preg_replace('/\s+/u', ' ', $line));
        $note = null;

        if (preg_match('/^(.*\S)\s*\(([^()]+)\)$/u', $line, $match)) {
            [$line, $note] = [$match[1], trim($match[2])];
        }

        [$amount, $max, $rest] = self::takeAmount($line);
        $unit = null;

        if ($amount !== null && preg_match('/^(\p{L}+)(\.?)\s+(.+)$/u', $rest, $match) && in_array(mb_strtolower($match[1]), self::UNITS, true)) {
            $unit = $match[1].$match[2];
            // "200 g de farine", "2 cups of milk"
            $rest = (string) preg_replace("/^(?:of |de |du |des |d['’])/iu", '', $match[3]);
        }

        return ['amount' => $amount, 'amount_max' => $max, 'unit' => $unit, 'name' => $rest, 'note' => $note !== '' ? $note : null];
    }

    /** "1½", "0.75" → "¾", "2.5" → "2½", "1.2" → "1.2" or "1,2" depending on the language. */
    public static function formatAmount(string|float|null $amount): string
    {
        if ($amount === null) {
            return '';
        }

        $value = round((float) $amount, 2);
        $whole = (int) floor($value);
        $part = round($value - $whole, 2);

        if ($part > 0 && ($sign = array_search($part, self::FRACTIONS, true)) !== false) {
            return ($whole > 0 ? (string) $whole : '').$sign;
        }

        return self::formatNumber($value);
    }

    /** At most two decimals, with a comma except in English. */
    public static function formatNumber(float $value): string
    {
        $text = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return app()->getLocale() === 'en' ? $text : str_replace('.', ',', $text);
    }

    /** @return array{string|null, string|null, string} amount, upper end of a range and the rest of the line; no amount: the whole line */
    private static function takeAmount(string $line): array
    {
        [$value, $rest] = self::takeNumber($line);
        $max = null;

        // "2-3 eggs", "1 – 2 slices", "2 bis 3 Eier", "2 to 3 eggs", "2 à 3 œufs", "2 a 3 huevos"
        if ($rest !== null && preg_match('/^(?:[-–—]|(?:bis|to|à|a) )\s*(.+)$/iu', $rest, $match)) {
            [$upper, $after] = self::takeNumber($match[1]);

            if ($after !== null && round($upper, 2) > round($value, 2)) {
                [$max, $rest] = [$upper, $after];
            }
        }

        // "100%" and lone numbers are text, not an amount.
        if ($rest === null || ! preg_match('/^\p{L}/u', $rest) || max($value, $max) > self::MAX_AMOUNT || round($value, 2) <= 0) {
            return [null, null, $line];
        }

        return [number_format($value, 2, '.', ''), $max === null ? null : number_format($max, 2, '.', ''), $rest];
    }

    /** @return array{float, string|null} the number at the start and what follows it; null without a number */
    private static function takeNumber(string $line): array
    {
        $signs = implode('', array_keys(self::FRACTIONS));

        if (preg_match("/^(\\d{1,4})?\\s?([{$signs}])\\s*(.*)$/u", $line, $match)) {
            return [(float) $match[1] + self::FRACTIONS[$match[2]], $match[3]];
        }

        if (preg_match('~^(?:(\d{1,4}) )?(\d{1,2})/(\d{1,2})(?!\d)\s*(.*)$~u', $line, $match) && (int) $match[3] > 0) {
            return [(float) $match[1] + (int) $match[2] / (int) $match[3], $match[4]];
        }

        if (preg_match('/^(\d+(?:[.,]\d+)?)\s*(.*)$/u', $line, $match)) {
            $number = $match[1];
            // "1.000 g" or "1,000 g" is a thousand; "0.125" stays a decimal.
            $number = preg_match('/^[1-9]\d{0,2}[.,]\d{3}$/', $number) ? str_replace(['.', ','], '', $number) : str_replace(',', '.', $number);

            return [(float) $number, $match[2]];
        }

        return [0.0, null];
    }
}
