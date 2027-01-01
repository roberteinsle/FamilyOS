<?php

use App\Models\Member;
use App\Models\Recipe;
use App\Models\ShoppingProduct;
use App\Models\User;
use App\Services\Recipes\RecipeService;

function soup(User $user): Recipe
{
    return app(RecipeService::class)->create($user, ['title' => 'Potato soup', 'ingredients_text' => "500 g potatoes\n2 onions\nsalt"]);
}

it('puts the ticked ingredients on the list with one tap', function () {
    $erika = parentUser();
    $recipe = soup($erika);
    $ids = $recipe->ingredients->pluck('id', 'name');

    $page = $this->actingAs($erika)->get("/recipes/{$recipe->id}")->assertOk()->assertSee('Add to shopping list')->getContent();
    // Salt is in every kitchen, so it starts unticked.
    expect($page)->toMatch('/value="'.$ids['potatoes'].'"[^>]*checked/')->not->toMatch('/value="'.$ids['salt'].'"[^>]*checked/');

    $this->actingAs($erika)->post("/recipes/{$recipe->id}/shopping", ['ingredient_ids' => [$ids['potatoes'], $ids['onions']]])
        ->assertRedirect("/recipes/{$recipe->id}");
    $this->get("/recipes/{$recipe->id}")->assertSee('2 ingredients are on the shopping list.');

    $onList = ShoppingProduct::with('current')->get()->keyBy('name_key');
    expect($onList)->toHaveCount(2)
        ->and($onList['potatoes']->current->note)->toBe('500 g')
        ->and($onList['onions']->current->quantity)->toBe(2);
});

it('has the same over the API and ignores ingredients of other recipes', function () {
    $erika = parentUser();
    $recipe = soup($erika);
    $other = soup($erika);
    $ids = $recipe->ingredients->pluck('id', 'name');

    $this->actingAs($erika)->getJson("/api/recipes/{$recipe->id}")->assertOk()
        ->assertJsonPath('data.ingredients.0.id', $ids['potatoes'])
        ->assertJsonPath('data.shopping_preselected', [$ids['potatoes'], $ids['onions']]);
    $this->actingAs($erika)->postJson("/api/recipes/{$recipe->id}/shopping", ['ingredient_ids' => [$recipe->ingredients[0]->id, $other->ingredients[1]->id]])
        ->assertOk()->assertJsonPath('data.added', 1);
    $this->actingAs($erika)->postJson("/api/recipes/{$recipe->id}/shopping", ['ingredient_ids' => []])->assertUnprocessable();
    $this->actingAs($erika)->postJson("/api/recipes/{$recipe->id}/shopping", ['ingredient_ids' => ["' OR 1=1 --"]])->assertUnprocessable();
});

it('refuses recipes of other families', function () {
    $recipe = soup(parentUser());
    $stranger = User::factory()->create();
    Member::factory()->withUser($stranger)->create();

    $this->actingAs($stranger)->postJson("/api/recipes/{$recipe->id}/shopping", ['ingredient_ids' => $recipe->ingredients->modelKeys()])->assertNotFound();
    expect(ShoppingProduct::count())->toBe(0);
});

it('offers nothing without the shopping module', function () {
    config(['familyos.modules' => ['tasks', 'recipes']]);
    $erika = parentUser();
    $recipe = soup($erika);

    $this->actingAs($erika)->get("/recipes/{$recipe->id}")->assertOk()->assertDontSee('Add to shopping list');
    $this->actingAs($erika)->getJson("/api/recipes/{$recipe->id}")->assertOk()->assertJsonPath('data.shopping_preselected', null);
    $this->actingAs($erika)->postJson("/api/recipes/{$recipe->id}/shopping", ['ingredient_ids' => $recipe->ingredients->modelKeys()])->assertNotFound();
});
