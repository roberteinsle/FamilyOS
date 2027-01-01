<?php

/*
 * Common groceries in every UI language (App\Services\Shopping\ShoppingCatalog).
 * Products: category, offered to a new family for tapping, names.
 */
$products = <<<'LIST'
produce|1|Bananas|Bananen|Bananes|Plátanos
produce|1|Apples|Äpfel|Pommes|Manzanas
produce|1|Tomatoes|Tomaten|Tomates|Tomates
produce|1|Potatoes|Kartoffeln|Pommes de terre|Patatas
produce|1|Onions|Zwiebeln|Oignons|Cebollas
produce|0|Cucumber|Gurke|Concombre|Pepino
produce|0|Peppers|Paprika|Poivrons|Pimientos
produce|0|Carrots|Möhren|Carottes|Zanahorias
produce|0|Lettuce|Salat|Salade|Lechuga
produce|0|Garlic|Knoblauch|Ail|Ajo
produce|0|Lemons|Zitronen|Citrons|Limones
produce|0|Oranges|Orangen|Oranges|Naranjas
produce|0|Grapes|Trauben|Raisin|Uvas
produce|0|Strawberries|Erdbeeren|Fraises|Fresas
produce|0|Mushrooms|Champignons|Champignons|Champiñones
produce|0|Broccoli|Brokkoli|Brocoli|Brócoli
produce|0|Cauliflower|Blumenkohl|Chou-fleur|Coliflor
produce|0|Courgette|Zucchini|Courgette|Calabacín
produce|0|Leek|Lauch|Poireau|Puerro
produce|0|Avocado|Avocado|Avocat|Aguacate
produce|0|Spinach|Spinat|Épinards|Espinacas
produce|0|Parsley|Petersilie|Persil|Perejil
produce|0|Basil|Basilikum|Basilic|Albahaca
produce|0|Ginger|Ingwer|Gingembre|Jengibre
bakery|1|Bread|Brot|Pain|Pan
bakery|0|Rolls|Brötchen|Petits pains|Panecillos
bakery|0|Toast|Toast|Pain de mie|Pan de molde
meat_fish|1|Salami|Salami|Salami|Salami
meat_fish|0|Ham|Schinken|Jambon|Jamón
meat_fish|0|Cold cuts|Aufschnitt|Charcuterie|Embutido
meat_fish|0|Minced meat|Hackfleisch|Viande hachée|Carne picada
meat_fish|0|Chicken|Hähnchen|Poulet|Pollo
meat_fish|0|Sausages|Würstchen|Saucisses|Salchichas
meat_fish|0|Bacon|Speck|Lardons|Beicon
meat_fish|0|Salmon|Lachs|Saumon|Salmón
meat_fish|0|Fish|Fisch|Poisson|Pescado
dairy|1|Milk|Milch|Lait|Leche
dairy|1|Butter|Butter|Beurre|Mantequilla
dairy|1|Eggs|Eier|Œufs|Huevos
dairy|1|Cheese|Käse|Fromage|Queso
dairy|1|Yoghurt|Joghurt|Yaourt|Yogur
dairy|0|Cream|Sahne|Crème|Nata
dairy|0|Quark|Quark|Fromage blanc|Queso fresco batido
dairy|0|Cream cheese|Frischkäse|Fromage frais|Queso crema
dairy|0|Sour cream|Schmand|Crème fraîche|Nata agria
dairy|0|Mozzarella|Mozzarella|Mozzarella|Mozzarella
dairy|0|Parmesan|Parmesan|Parmesan|Parmesano
frozen|0|Pizza|Pizza|Pizza|Pizza
frozen|0|Fish fingers|Fischstäbchen|Bâtonnets de poisson|Varitas de pescado
frozen|0|Ice cream|Eis|Glace|Helado
frozen|0|Chips (frozen)|Pommes|Frites|Patatas fritas congeladas
frozen|0|Peas|Erbsen|Petits pois|Guisantes
pantry|1|Pasta|Nudeln|Pâtes|Pasta
pantry|1|Rice|Reis|Riz|Arroz
pantry|1|Coffee|Kaffee|Café|Café
pantry|0|Tea|Tee|Thé|Té
pantry|0|Flour|Mehl|Farine|Harina
pantry|0|Sugar|Zucker|Sucre|Azúcar
pantry|0|Salt|Salz|Sel|Sal
pantry|0|Pepper|Pfeffer|Poivre|Pimienta
pantry|0|Oil|Öl|Huile|Aceite
pantry|0|Olive oil|Olivenöl|Huile d’olive|Aceite de oliva
pantry|0|Vinegar|Essig|Vinaigre|Vinagre
pantry|0|Passata|Passierte Tomaten|Coulis de tomates|Tomate triturado
pantry|0|Tomato purée|Tomatenmark|Concentré de tomates|Tomate concentrado
pantry|0|Muesli|Müsli|Muesli|Muesli
pantry|0|Oats|Haferflocken|Flocons d’avoine|Copos de avena
pantry|0|Jam|Marmelade|Confiture|Mermelada
pantry|0|Honey|Honig|Miel|Miel
pantry|0|Ketchup|Ketchup|Ketchup|Kétchup
pantry|0|Mustard|Senf|Moutarde|Mostaza
pantry|0|Mayonnaise|Mayonnaise|Mayonnaise|Mayonesa
pantry|0|Stock|Brühe|Bouillon|Caldo
pantry|0|Lentils|Linsen|Lentilles|Lentejas
pantry|0|Chickpeas|Kichererbsen|Pois chiches|Garbanzos
pantry|0|Kidney beans|Kidneybohnen|Haricots rouges|Alubias rojas
pantry|0|Sweetcorn|Mais|Maïs|Maíz
pantry|0|Tuna|Thunfisch|Thon|Atún
pantry|0|Baking powder|Backpulver|Levure chimique|Levadura química
pantry|0|Yeast|Hefe|Levure|Levadura
pantry|0|Coconut milk|Kokosmilch|Lait de coco|Leche de coco
snacks|0|Chocolate|Schokolade|Chocolat|Chocolate
snacks|0|Crisps|Chips|Chips|Patatas fritas
snacks|0|Biscuits|Kekse|Biscuits|Galletas
snacks|0|Nuts|Nüsse|Noix|Frutos secos
snacks|0|Gummy bears|Gummibärchen|Bonbons|Gominolas
drinks|1|Water|Wasser|Eau|Agua
drinks|0|Apple juice|Apfelsaft|Jus de pomme|Zumo de manzana
drinks|0|Orange juice|Orangensaft|Jus d’orange|Zumo de naranja
drinks|0|Cola|Cola|Cola|Cola
drinks|0|Beer|Bier|Bière|Cerveza
drinks|0|Wine|Wein|Vin|Vino
household|1|Toilet paper|Klopapier|Papier toilette|Papel higiénico
household|1|Kitchen roll|Küchenrolle|Essuie-tout|Papel de cocina
household|0|Dishwasher tablets|Spültabs|Pastilles lave-vaisselle|Pastillas lavavajillas
household|0|Washing-up liquid|Spülmittel|Liquide vaisselle|Lavavajillas
household|0|Laundry detergent|Waschmittel|Lessive|Detergente
household|0|Bin bags|Müllbeutel|Sacs-poubelle|Bolsas de basura
household|0|Baking paper|Backpapier|Papier cuisson|Papel de horno
household|0|Aluminium foil|Alufolie|Papier aluminium|Papel de aluminio
household|0|Batteries|Batterien|Piles|Pilas
drugstore|1|Toothpaste|Zahnpasta|Dentifrice|Pasta de dientes
drugstore|0|Shampoo|Shampoo|Shampooing|Champú
drugstore|0|Shower gel|Duschgel|Gel douche|Gel de ducha
drugstore|0|Soap|Seife|Savon|Jabón
drugstore|0|Tissues|Taschentücher|Mouchoirs|Pañuelos
drugstore|0|Plasters|Pflaster|Pansements|Tiritas
drugstore|0|Deodorant|Deo|Déodorant|Desodorante
baby_pet|0|Nappies|Windeln|Couches|Pañales
baby_pet|0|Wet wipes|Feuchttücher|Lingettes|Toallitas
baby_pet|0|Cat food|Katzenfutter|Nourriture pour chat|Comida para gatos
baby_pet|0|Dog food|Hundefutter|Nourriture pour chien|Comida para perros
LIST;

return [
    // Offered as the shop of a product until the family uses its own.
    'shops' => [
        'en' => ['Aldi', 'Lidl', 'Tesco'],
        'de' => ['Aldi', 'Edeka', 'Rewe', 'Lidl', 'dm'],
        'fr' => ['Carrefour', 'E.Leclerc', 'Lidl'],
        'es' => ['Mercadona', 'Carrefour', 'Lidl'],
    ],

    // At home in nearly every kitchen, lower case: not preselected when a recipe goes on the list.
    'staples' => [
        'salt', 'pepper', 'water', 'oil', 'sugar', 'salt and pepper',
        'salz', 'pfeffer', 'wasser', 'öl', 'zucker', 'salz und pfeffer', 'salz, pfeffer',
        'sel', 'poivre', 'eau', 'huile', 'sucre', 'sel et poivre', 'sel, poivre',
        'sal', 'pimienta', 'agua', 'aceite', 'azúcar', 'sal y pimienta',
    ],

    'products' => array_map(function (string $line): array {
        [$category, $starter, $en, $de, $fr, $es] = explode('|', $line);

        return [$category, $starter === '1', 'en' => $en, 'de' => $de, 'fr' => $fr, 'es' => $es];
    }, explode("\n", $products)),
];
