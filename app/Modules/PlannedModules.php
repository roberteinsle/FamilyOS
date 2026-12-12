<?php

namespace App\Modules;

/**
 * Modules that are planned in an issue but not built yet, shown as "coming
 * soon" on the landing page. Once a module is registered and active, the
 * landing page shows it from the ModuleRegistry instead and drops it here
 * automatically; remove its entry when it ships.
 */
class PlannedModules
{
    /** @return list<array{key: string, label: string, description: string}> */
    public static function all(): array
    {
        return [
            // #21
            ['key' => 'shopping', 'label' => __('Shopping list'), 'description' => __('Shared lists for the supermarket, quick to fill and to tick off, even without signal.')],
            // #22
            ['key' => 'recipes', 'label' => __('Recipes and meal plan'), 'description' => __('Collect your family recipes, plan the week and send the ingredients to the shopping list.')],
        ];
    }

    /** @return list<array{key: string, label: string, description: string}> Planned modules that are not active yet. */
    public static function upcoming(ModuleRegistry $registry): array
    {
        return array_values(array_filter(self::all(), fn (array $module) => ! $registry->isActive($module['key'])));
    }
}
