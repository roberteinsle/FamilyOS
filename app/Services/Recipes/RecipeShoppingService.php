<?php

namespace App\Services\Recipes;

use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\User;
use App\Modules\Contracts\ShoppingListSink;
use App\Modules\ModuleRegistry;
use Illuminate\Contracts\Container\Container;

/** Puts ingredients of a recipe on the shopping list, if this instance has one (ShoppingListSink). */
class RecipeShoppingService
{
    public function __construct(private RecipeService $recipes, private ModuleRegistry $modules, private Container $container) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return ['ingredient_ids' => ['required', 'array', 'max:100'], 'ingredient_ids.*' => ['uuid']];
    }

    /**
     * Ingredients ticked at first: all but what nearly every kitchen has.
     *
     * @return list<string>|null null without a shopping list
     */
    public function preselected(Recipe $recipe): ?array
    {
        $list = $this->list();

        return $list === null ? null : array_values($recipe->ingredients
            ->reject(fn (RecipeIngredient $ingredient) => $list->isStaple($ingredient->name))
            ->modelKeys());
    }

    /**
     * @param  list<string>  $ingredientIds  others than the recipe's own are ignored
     * @return int number of ingredients added
     */
    public function add(User $actor, Recipe $recipe, array $ingredientIds): int
    {
        $me = $this->recipes->sameFamily($actor, $recipe);
        $list = $this->list() ?? abort(404);
        $chosen = $recipe->ingredients->whereIn('id', $ingredientIds);

        $list->add($me->family, $me, array_values($chosen->map(fn (RecipeIngredient $ingredient) => [
            'name' => $ingredient->name,
            'quantity' => $ingredient->quantity(),
        ])->all()));

        return $chosen->count();
    }

    private function list(): ?ShoppingListSink
    {
        return $this->modules->isActive('shopping') && $this->container->bound(ShoppingListSink::class)
            ? $this->container->make(ShoppingListSink::class)
            : null;
    }
}
