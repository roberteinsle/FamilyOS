<?php

namespace App\Modules\Shopping;

use App\Models\Family;
use App\Modules\Contracts\HasFamilyData;
use App\Modules\Contracts\Module;
use App\Services\Shopping\ShoppingService;

/** The family's shopping list (#21); its logic lives in App\Services\Shopping. */
class ShoppingModule implements HasFamilyData, Module
{
    public function key(): string
    {
        return 'shopping';
    }

    public function label(): string
    {
        return __('Shopping');
    }

    public function description(): string
    {
        return __('One shared shopping list, filled by tapping instead of typing: it learns what you buy often and what is probably due again. It remembers the shop or brand, shows amounts large and works in the shop without signal.');
    }

    public function icon(): string
    {
        return 'modules.shopping.icon';
    }

    public function routeName(): string
    {
        return 'shopping.index';
    }

    public function apiPrefix(): string
    {
        return 'shopping';
    }

    public function filamentResources(): array
    {
        return [];
    }

    public function homeWidgets(): array
    {
        return [new ShoppingWidget];
    }

    public function exportFamilyData(Family $family): array
    {
        return ['products' => app(ShoppingService::class)->forExport($family)];
    }

    public function purgeFamilyData(Family $family): void
    {
        // Everything cascades with the family row.
    }
}
