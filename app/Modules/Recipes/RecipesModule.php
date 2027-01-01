<?php

namespace App\Modules\Recipes;

use App\Http\Resources\RecipeResource;
use App\Models\Family;
use App\Modules\Contracts\HasFamilyData;
use App\Modules\Contracts\HasNotificationTypes;
use App\Modules\Contracts\Module;
use App\Services\Recipes\RecipeImageService;
use App\Services\Recipes\RecipeService;

/** The family's recipe collection (#22); its logic lives in App\Services\Recipes. */
class RecipesModule implements HasFamilyData, HasNotificationTypes, Module
{
    public function key(): string
    {
        return 'recipes';
    }

    public function label(): string
    {
        return __('Recipes');
    }

    public function description(): string
    {
        return __('Collect your family recipes in one place: with a photo, ingredients and steps, sorted by category and tag. Search by title or ingredient and rate every recipe with up to five stars.');
    }

    public function icon(): string
    {
        return 'modules.recipes.icon';
    }

    public function routeName(): string
    {
        return 'recipes.index';
    }

    public function apiPrefix(): string
    {
        return 'recipes';
    }

    public function filamentResources(): array
    {
        return [];
    }

    public function homeWidgets(): array
    {
        return [];
    }

    public function exportFamilyData(Family $family): array
    {
        return ['recipes' => RecipeResource::collection(app(RecipeService::class)->forExport($family))->resolve()];
    }

    public function purgeFamilyData(Family $family): void
    {
        // Rows cascade with the family row; photo files live on a disk.
        app(RecipeImageService::class)->deleteAllOfFamily($family);
    }

    public function notificationTypes(): array
    {
        return ['recipe_import' => __('A recipe you shared from another app was read')];
    }
}
