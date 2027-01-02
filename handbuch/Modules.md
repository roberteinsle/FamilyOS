# Modules

FamilyOS is one app with several modules. Today there are **[Tasks](Tasks.md)**, **[Recipes](Recipes.md)** and **[Shopping](Shopping.md)**; a meal plan will follow as a further module.

## For families

- **Home** (`/`): guests are sent to the public landing page with the modules (`/en`, `/de`, `/fr`, `/es`); signed in: a greeting, the notification card and one card per module (e.g. the next open tasks).
- **Navigation:** on phones a tab bar at the bottom (Home and one tab per module); on larger screens the same entries at the top. The logo goes home. The round profile button at the top right (your initial) opens a menu with Family, Admin area (admins only), Passkeys and Sign out (signing out, also in the admin area, ends on the public start page); it works with the keyboard and closes with Escape or a click outside.
- All modules are on for every family.
- **Waiting:** when a page takes longer than a moment, a thin bar moves at the top. A tapped button shows a spinner and stays locked until the answer is there, so nothing is sent twice. Photos fade in once they are loaded.

## For operators

`config/familyos.php` lists the active modules in tab bar order:

```php
'modules' => ['tasks', 'recipes', 'shopping'],
```

A key without a registered module is ignored.

## For developers

- A module implements `App\Modules\Contracts\Module`: key, translated label, translated description (shown on the public landing page), icon (Blade view), web route for the navigation, API prefix, Filament resources and home widgets (`App\Modules\Contracts\HomeWidget`).
- It registers itself in its own service provider (in `register()`, listed in `bootstrap/providers.php` after `ModuleServiceProvider`): `app(ModuleRegistry::class)->register(new MyModule)`.
- Navigation, home page widgets and the admin panel's resources are built from `App\Modules\ModuleRegistry` only.
- Modules never use another module's models or tables. Cross-module work goes through contracts in `App\Modules\Contracts`, e.g. `ShoppingListSink` (add items to a family's shopping list; implemented by the shopping module, used by recipes).
- **Landing page:** active modules appear there with their label, description and icon straight from the registry. Modules that are planned in an issue but not built yet are listed in `App\Modules\PlannedModules` and shown as "coming soon"; once a module is active, it moves to "what FamilyOS does today" by itself. Remove its `PlannedModules` entry when it ships.
- **When you add or change a module:** update its label and description in `lang/de.json`, `lang/fr.json` and `lang/es.json` (the landing page is shown in every UI language), and its English manual page in `handbuch/` (one page per module, e.g. [Tasks](Tasks.md)); the wiki follows automatically.
- The tasks module (`App\Modules\Tasks`) describes the existing tasks feature; its logic stays in `App\Services\Tasks\TaskService`.
- Every text goes through `__()` and is translated in `lang/de.json`, `lang/fr.json` and `lang/es.json`; `tests/Unit/TranslationsTest.php` fails on a missing key. Product names in texts use the `:app` placeholder with `config('app.name')`.
