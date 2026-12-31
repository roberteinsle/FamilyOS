<?php

use App\Services\Recipes\IngredientText;
use Tests\TestCase;

uses(TestCase::class);

it('reads ingredient lines the way people write them', function (string $line, ?string $amount, ?string $unit, string $name, ?string $note = null, ?string $max = null) {
    expect(IngredientText::parse($line))->toBe(['amount' => $amount, 'amount_max' => $max, 'unit' => $unit, 'name' => $name, 'note' => $note]);
})->with([
    ['500 g Mehl', '500.00', 'g', 'Mehl'],
    ['500g flour', '500.00', 'g', 'flour'],
    ['1,5 kg Kartoffeln (mehlig)', '1.50', 'kg', 'Kartoffeln', 'mehlig'],
    ['1.000 g Zucker', '1000.00', 'g', 'Zucker'],
    ['0.125 l milk', '0.13', 'l', 'milk'],
    ['1/2 TL Salz', '0.50', 'TL', 'Salz'],
    ['1 1/2 cups of milk', '1.50', 'cups', 'milk'],
    ['1½ tsp salt', '1.50', 'tsp', 'salt'],
    ['½ Zitrone', '0.50', null, 'Zitrone'],
    ['1 Pck. Vanillezucker', '1.00', 'Pck.', 'Vanillezucker'],
    ['200 g de farine', '200.00', 'g', 'farine'],
    ['2 cucharadas de aceite', '2.00', 'cucharadas', 'aceite'],
    ['2 rote Zwiebeln', '2.00', null, 'rote Zwiebeln'],
    ['3 Zehen', '3.00', null, 'Zehen'],
    // Ranges.
    ['1–2 Scheiben Cheddarkäse', '1.00', 'Scheiben', 'Cheddarkäse', null, '2.00'],
    ['2-3 Eier (Größe M)', '2.00', null, 'Eier', 'Größe M', '3.00'],
    ['1 - 1 1/2 TL Salz', '1.00', 'TL', 'Salz', null, '1.50'],
    ['½–1 Zitrone', '0.50', null, 'Zitrone', null, '1.00'],
    ['1.000-1.500 g Mehl', '1000.00', 'g', 'Mehl', null, '1500.00'],
    ['2 bis 3 Eier', '2.00', null, 'Eier', null, '3.00'],
    ['2 to 3 cups of milk', '2.00', 'cups', 'milk', null, '3.00'],
    ['2 à 3 œufs', '2.00', null, 'œufs', null, '3.00'],
    ['2 a 3 huevos', '2.00', null, 'huevos', null, '3.00'],
    // No clear amount: the line stays as it is.
    ['Salz', null, null, 'Salz'],
    ['3-2 Eier', null, null, '3-2 Eier'],
    ['1-1/2 cups milk', null, null, '1-1/2 cups milk'],
    ['2-3', null, null, '2-3'],
    ['7-Up', null, null, '7-Up'],
    ['1-99999999999 g Mehl', null, null, '1-99999999999 g Mehl'],
    ['1/0 Eier', null, null, '1/0 Eier'],
    ['12', null, null, '12'],
    ['99999999999 g Mehl', null, null, '99999999999 g Mehl'],
]);

it('drops bullets and empty lines', function () {
    expect(IngredientText::lines("- 2 eggs\r\n\n • milk \n  "))->toBe(['2 eggs', 'milk']);
});

it('writes amounts for the language', function () {
    expect(IngredientText::formatAmount('0.50'))->toBe('½')
        ->and(IngredientText::formatAmount('2.33'))->toBe('2⅓')
        ->and(IngredientText::formatAmount('500.00'))->toBe('500')
        ->and(IngredientText::formatAmount('1.20'))->toBe('1.2')
        ->and(IngredientText::formatAmount(null))->toBe('');
    app()->setLocale('de');
    expect(IngredientText::formatAmount('1.20'))->toBe('1,2');
});
