<?php

/*
 * Sample family for app reviews (App\Services\Auth\ReviewAccess). Invented
 * people only. "for" are positions in "members", "due" are days from today.
 */
return [
    'en' => [
        'family' => 'Sample family',
        'members' => ['Erika', 'Max', 'Mia', 'Ben'],
        'tasks' => [
            ['title' => 'Pack the swimming bag', 'pinned' => true, 'due' => 1, 'for' => [2], 'steps' => ['Towel', 'Swimsuit', 'Goggles']],
            ['title' => 'Return the library books', 'due' => -2, 'for' => [0]],
            ['title' => 'Put the bins out', 'due' => 3, 'repeat' => 14, 'for' => [1]],
            ['title' => 'Buy a birthday present', 'notes' => 'Ideas: https://example.com/presents', 'due' => 5, 'for' => [0, 1]],
            ['title' => 'Water the plants'],
            ['title' => 'Practise spelling', 'due' => 0, 'for' => [3]],
            ['title' => 'Call the dentist', 'for' => [0], 'done' => true],
        ],
        'recipes' => [
            ['title' => 'Lentil soup', 'category' => 'soup', 'portions' => 4, 'prep_minutes' => 45, 'tags' => ['quick'],
                'ingredients_text' => "300 g lentils\n3 carrots\n1 onion\n1 l vegetable stock\n1 tbsp vinegar",
                'steps' => ['Dice the carrots and the onion and fry them briefly.', 'Add lentils and stock and simmer for 40 minutes.', 'Season with vinegar.']],
            ['title' => 'Pancakes', 'category' => 'dessert', 'portions' => 4, 'prep_minutes' => 20, 'tags' => ['kids'],
                'ingredients_text' => "250 g flour\n500 ml milk\n3 eggs\n1 pinch salt\nbutter (for the pan)",
                'steps' => ['Whisk flour, milk, eggs and salt until smooth.', 'Bake thin pancakes in hot butter.']],
            ['title' => 'Tomato pasta', 'category' => 'main', 'portions' => 4, 'prep_minutes' => 25, 'tags' => [],
                'ingredients_text' => "500 g pasta\n800 g chopped tomatoes\n2 cloves garlic\n2 tbsp olive oil\nsalt",
                'steps' => ['Cook the pasta.', 'Fry the garlic in oil, add the tomatoes and simmer for 15 minutes.', 'Mix and serve.']],
        ],
        'bought' => [['name' => 'Bread', 'shop' => 'Bakery', 'category' => 'bakery'], ['name' => 'Yoghurt', 'shop' => 'Supermarket', 'category' => 'dairy']],
        'shopping' => [
            ['name' => 'Milk', 'shop' => 'Supermarket', 'category' => 'dairy', 'quantity' => 2],
            ['name' => 'Bananas', 'shop' => 'Supermarket', 'category' => 'produce'],
            ['name' => 'Pasta', 'shop' => 'Supermarket', 'category' => 'pantry', 'quantity' => 3],
            ['name' => 'Toothpaste', 'shop' => 'Drugstore', 'category' => 'drugstore'],
        ],
    ],
    'de' => [
        'family' => 'Familie Mustermann',
        'members' => ['Erika', 'Max', 'Mia', 'Ben'],
        'tasks' => [
            ['title' => 'Schwimmtasche packen', 'pinned' => true, 'due' => 1, 'for' => [2], 'steps' => ['Handtuch', 'Badeanzug', 'Schwimmbrille']],
            ['title' => 'Bücher zurückbringen', 'due' => -2, 'for' => [0]],
            ['title' => 'Mülltonnen rausstellen', 'due' => 3, 'repeat' => 14, 'for' => [1]],
            ['title' => 'Geburtstagsgeschenk kaufen', 'notes' => 'Ideen: https://example.com/geschenke', 'due' => 5, 'for' => [0, 1]],
            ['title' => 'Blumen gießen'],
            ['title' => 'Diktat üben', 'due' => 0, 'for' => [3]],
            ['title' => 'Zahnarzt anrufen', 'for' => [0], 'done' => true],
        ],
        'recipes' => [
            ['title' => 'Linsensuppe', 'category' => 'soup', 'portions' => 4, 'prep_minutes' => 45, 'tags' => ['schnell'],
                'ingredients_text' => "300 g Tellerlinsen\n3 Karotten\n1 Zwiebel\n1 l Gemüsebrühe\n1 EL Essig",
                'steps' => ['Karotten und Zwiebel würfeln und kurz anbraten.', 'Linsen und Brühe dazugeben und 40 Minuten köcheln lassen.', 'Mit Essig abschmecken.']],
            ['title' => 'Pfannkuchen', 'category' => 'dessert', 'portions' => 4, 'prep_minutes' => 20, 'tags' => ['kinder'],
                'ingredients_text' => "250 g Mehl\n500 ml Milch\n3 Eier\n1 Prise Salz\nButter (für die Pfanne)",
                'steps' => ['Mehl, Milch, Eier und Salz glatt rühren.', 'In heißer Butter dünne Pfannkuchen backen.']],
            ['title' => 'Nudeln mit Tomatensoße', 'category' => 'main', 'portions' => 4, 'prep_minutes' => 25, 'tags' => [],
                'ingredients_text' => "500 g Nudeln\n800 g gehackte Tomaten\n2 Zehen Knoblauch\n2 EL Olivenöl\nSalz",
                'steps' => ['Nudeln kochen.', 'Knoblauch im Öl anbraten, Tomaten dazugeben und 15 Minuten köcheln lassen.', 'Mischen und servieren.']],
        ],
        'bought' => [['name' => 'Brot', 'shop' => 'Bäcker', 'category' => 'bakery'], ['name' => 'Joghurt', 'shop' => 'Supermarkt', 'category' => 'dairy']],
        'shopping' => [
            ['name' => 'Milch', 'shop' => 'Supermarkt', 'category' => 'dairy', 'quantity' => 2],
            ['name' => 'Bananen', 'shop' => 'Supermarkt', 'category' => 'produce'],
            ['name' => 'Nudeln', 'shop' => 'Supermarkt', 'category' => 'pantry', 'quantity' => 3],
            ['name' => 'Zahnpasta', 'shop' => 'Drogerie', 'category' => 'drugstore'],
        ],
    ],
];
