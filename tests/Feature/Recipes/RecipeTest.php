<?php

use App\Models\Family;
use App\Models\Member;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Family\FamilyDataService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(fn () => Storage::fake('recipe-images'));

function recipeChild(User $parent): User
{
    $user = User::factory()->create();
    Member::factory()->child()->withUser($user)->create(['family_id' => $parent->member->family_id]);

    return $user;
}

function recipeStranger(): User
{
    $user = User::factory()->create();
    Member::factory()->withUser($user)->create();

    return $user;
}

function recipeOf(User $user, array $attributes = []): Recipe
{
    return Recipe::factory()->create(['family_id' => $user->member->family_id, 'created_by_id' => $user->member->id, ...$attributes]);
}

function recipePhoto(): UploadedFile
{
    return UploadedFile::fake()->image('soup.jpg', 2000, 1000);
}

it('creates, shows and changes a recipe with the plain form', function () {
    $erika = parentUser();

    $this->actingAs($erika)->get('/recipes')->assertOk()->assertSee('No recipes yet');
    $this->actingAs($erika)->get('/recipes/new')->assertOk();
    $this->actingAs($erika)->post('/recipes', [
        'title' => ' Potato soup ',
        'category' => 'soup',
        'portions' => '4',
        'prep_minutes' => '',
        'ingredients_text' => "- 500g potatoes\r\n1 onion (chopped)\r\n\r\nsalt",
        'steps_text' => "1. Peel <b>everything</b>.\r\n\r\n2) Simmer for 20 minutes.",
        'tags_text' => 'Quick, #vegetarian, quick,',
        'description' => 'From https://example.com/soup',
        'image' => recipePhoto(),
    ])->assertSessionHasNoErrors()->assertRedirect();

    $recipe = Recipe::firstOrFail();
    expect($recipe->title)->toBe('Potato soup')
        ->and($recipe->prep_minutes)->toBeNull()
        ->and($recipe->steps)->toBe(['Peel <b>everything</b>.', 'Simmer for 20 minutes.'])
        ->and($recipe->tags)->toBe(['quick', 'vegetarian'])
        ->and($recipe->ingredients->map->line()->all())->toBe(['500 g potatoes', '1 onion (chopped)', 'salt'])
        ->and(Storage::disk('recipe-images')->allFiles())->toHaveCount(2);

    $this->actingAs($erika)->get("/recipes/{$recipe->id}")->assertOk()
        ->assertSee('potatoes')->assertSee('Peel <b>everything</b>.')->assertSee('href="https://example.com/soup"', false)
        ->assertSee('aria-current="page"', false);
    $this->actingAs($erika)->get('/recipes')->assertOk()->assertSee('Potato soup')->assertSee('quick');
    $this->actingAs($erika)->get("/recipes/{$recipe->id}/edit")->assertOk()->assertSee("500 g potatoes\n1 onion (chopped)\nsalt", false);

    $this->actingAs($erika)->put("/recipes/{$recipe->id}", ['title' => 'Soup', 'ingredients_text' => '', 'steps_text' => '', 'tags_text' => '', 'remove_image' => '1'])
        ->assertRedirect("/recipes/{$recipe->id}");
    $recipe = $recipe->fresh();
    expect($recipe->title)->toBe('Soup')
        ->and($recipe->portions)->toBe(4)
        ->and($recipe->steps)->toBe([])
        ->and($recipe->tags)->toBe([])
        ->and($recipe->ingredients)->toHaveCount(0)
        ->and($recipe->image_id)->toBeNull()
        ->and(Storage::disk('recipe-images')->allFiles())->toBe([]);

    $this->actingAs($erika)->delete("/recipes/{$recipe->id}")->assertRedirect('/recipes');
    $this->actingAs($erika)->get("/recipes/{$recipe->id}")->assertNotFound();
});

it('needs only a title', function () {
    $erika = parentUser();
    $this->actingAs($erika)->postJson('/api/recipes', ['title' => 'Pancakes'])->assertCreated()
        ->assertJsonPath('data.portions', 4)->assertJsonPath('data.category', 'other')
        ->assertJsonPath('data.ingredients', [])->assertJsonPath('data.image_url', null);
    $this->actingAs($erika)->postJson('/api/recipes', ['title' => ' '])->assertJsonValidationErrors('title');
});

it('creates through the API once per client id', function () {
    $erika = parentUser();
    $id = (string) Str::uuid();
    $body = ['id' => $id, 'title' => 'Apple pie', 'ingredients' => [['amount' => 1.5, 'unit' => 'Schuss', 'name' => 'milk']], 'steps' => ['Bake.'], 'tags' => ['Sweet']];

    $this->actingAs($erika)->postJson('/api/recipes', $body)->assertCreated()
        ->assertJsonPath('data.ingredients.0', ['id' => Recipe::sole()->ingredients[0]->id, 'amount' => 1.5, 'amount_max' => null, 'unit' => 'Schuss', 'name' => 'milk', 'note' => null])
        ->assertJsonPath('data.tags', ['sweet']);
    $this->actingAs($erika)->postJson('/api/recipes', $body)->assertOk();
    $this->actingAs(recipeStranger())->postJson('/api/recipes', $body)->assertJsonValidationErrors('id');
    expect(Recipe::count())->toBe(1);

    // An unknown unit survives saving the web form unchanged.
    $recipe = Recipe::findOrFail($id);
    $this->actingAs($erika)->put("/recipes/{$id}", ['ingredients_text' => $recipe->ingredients[0]->line()."\n2 eggs"])->assertRedirect();
    expect($recipe->fresh()->ingredients->map->unit->all())->toBe(['Schuss', null]);

    // PATCH leaves everything that is not sent alone.
    $this->actingAs($erika)->patchJson("/api/recipes/{$id}", ['portions' => 8])->assertOk()
        ->assertJsonPath('data.portions', 8)->assertJsonPath('data.steps', ['Bake.'])->assertJsonCount(2, 'data.ingredients');
});

it('keeps the link to a video and only accepts web addresses', function () {
    $erika = parentUser();
    $this->actingAs($erika)->post('/recipes', ['title' => 'Pasta', 'source_url' => 'Look at this: https://www.tiktok.com/@example/video/1?a=1&b=2 '])->assertSessionHasNoErrors();
    $recipe = Recipe::firstOrFail();
    expect($recipe->source_url)->toBe('https://www.tiktok.com/@example/video/1?a=1&b=2');
    $this->actingAs($erika)->get("/recipes/{$recipe->id}")->assertOk()->assertSee('href="https://www.tiktok.com/@example/video/1?a=1&amp;b=2"', false)->assertSee('(tiktok.com)');

    $this->actingAs($erika)->patchJson("/api/recipes/{$recipe->id}", ['source_url' => null])->assertJsonPath('data.source_url', null);
});

it('rejects invalid input', function (array $input, string $field) {
    $this->actingAs(parentUser())->postJson('/api/recipes', ['title' => 'X', ...$input])->assertJsonValidationErrors($field);
})->with([
    [['category' => 'poison'], 'category'],
    [['source_url' => 'javascript:alert(1)'], 'source_url'],
    [['source_url' => 'data:text/html,x'], 'source_url'],
    [['source_url' => 'my cookbook'], 'source_url'],
    [['portions' => 0], 'portions'],
    [['prep_minutes' => 'abc'], 'prep_minutes'],
    [['steps' => ['a' => 'b']], 'steps'],
    [['steps' => [['x']]], 'steps.0'],
    [['tags' => [['x']]], 'tags.0'],
    [['tags' => array_map(strval(...), range(1, 11))], 'tags'],
    [['ingredients' => [['amount' => -1, 'name' => 'x']]], 'ingredients.0.amount'],
    [['ingredients' => [['amount' => 2, 'amount_max' => 1, 'name' => 'x']]], 'ingredients.0.amount_max'],
    [['ingredients' => [['amount_max' => 1, 'name' => 'x']]], 'ingredients.0.amount_max'],
    [['ingredients' => [['amount' => 1]]], 'ingredients.0.name'],
    [['ingredients_text' => str_repeat("egg\n", 101)], 'ingredients_text'],
    [['ingredients_text' => str_repeat('x', 256)], 'ingredients_text'],
]);

it('keeps recipes and photos inside the family', function () {
    $erika = parentUser();
    $recipe = recipeOf($erika);
    $this->actingAs($erika)->post("/api/recipes/{$recipe->id}/image", ['image' => recipePhoto()], ['Accept' => 'application/json'])->assertOk();
    $this->actingAs($erika)->get("/recipes/{$recipe->id}/image/thumb")->assertOk()->assertHeader('Content-Type', 'image/webp');

    $stranger = recipeStranger();
    $this->actingAs($stranger)->getJson('/api/recipes')->assertOk()->assertJsonCount(0, 'data');
    $this->actingAs($stranger)->get('/recipes?q='.$recipe->title)->assertOk()->assertDontSee("/recipes/{$recipe->id}");
    foreach (["/recipes/{$recipe->id}", "/recipes/{$recipe->id}/edit", "/recipes/{$recipe->id}/image/full", "/api/recipes/{$recipe->id}", "/api/recipes/{$recipe->id}/image/full"] as $url) {
        $this->actingAs($stranger)->get($url)->assertNotFound();
    }
    $this->actingAs($stranger)->patchJson("/api/recipes/{$recipe->id}", ['title' => 'Mine'])->assertNotFound();
    $this->actingAs($stranger)->putJson("/api/recipes/{$recipe->id}/rating", ['stars' => 1])->assertNotFound();
    $this->actingAs($stranger)->deleteJson("/api/recipes/{$recipe->id}/image")->assertNotFound();
    $this->actingAs($stranger)->deleteJson("/api/recipes/{$recipe->id}")->assertNotFound();

    $this->app['auth']->forgetGuards();
    $this->flushSession();
    $this->getJson('/api/recipes')->assertUnauthorized();
    $this->get("/recipes/{$recipe->id}/image/full")->assertRedirect('/login');
});

it('lets children add and rate, but change only their own recipes', function () {
    $erika = parentUser();
    $max = recipeChild($erika);
    $recipe = recipeOf($erika);

    $this->actingAs($max)->get("/recipes/{$recipe->id}")->assertOk()->assertDontSee("/recipes/{$recipe->id}/edit");
    $this->actingAs($max)->get("/recipes/{$recipe->id}/edit")->assertForbidden();
    $this->actingAs($max)->patchJson("/api/recipes/{$recipe->id}", ['title' => 'X'])->assertForbidden();
    $this->actingAs($max)->post("/api/recipes/{$recipe->id}/image", ['image' => recipePhoto()], ['Accept' => 'application/json'])->assertForbidden();
    $this->actingAs($max)->deleteJson("/api/recipes/{$recipe->id}")->assertForbidden();
    $this->actingAs($max)->putJson("/api/recipes/{$recipe->id}/rating", ['stars' => 5])->assertOk();

    $own = $this->actingAs($max)->postJson('/api/recipes', ['title' => 'Milkshake'])->assertCreated()->json('data.id');
    $this->actingAs($max)->patchJson("/api/recipes/{$own}", ['title' => 'Banana milkshake'])->assertOk();
    $this->actingAs($erika)->deleteJson("/api/recipes/{$own}")->assertNoContent();
});

it('averages one rating per member', function () {
    $erika = parentUser();
    $max = recipeChild($erika);
    $recipe = recipeOf($erika);

    $this->actingAs($erika)->putJson("/api/recipes/{$recipe->id}/rating", ['stars' => 2])->assertOk();
    $this->actingAs($erika)->putJson("/api/recipes/{$recipe->id}/rating", ['stars' => 4])->assertJsonPath('data.stars', 4);
    $this->actingAs($max)->putJson("/api/recipes/{$recipe->id}/rating", ['stars' => 5])->assertJsonPath('data.stars', 4.5)->assertJsonCount(2, 'data.ratings');
    $this->actingAs($max)->putJson("/api/recipes/{$recipe->id}/rating", ['stars' => 6])->assertJsonValidationErrors('stars');
    $this->actingAs($max)->deleteJson("/api/recipes/{$recipe->id}/rating")->assertJsonPath('data.stars', 4);

    // Web: tapping the chosen star sends 0 and removes it.
    $this->actingAs($erika)->put("/recipes/{$recipe->id}/rating", ['stars' => 0])->assertRedirect("/recipes/{$recipe->id}");
    expect($recipe->fresh()->averageStars())->toBeNull();
});

it('searches, filters and sorts', function () {
    $erika = parentUser();
    $soup = recipeOf($erika, ['title' => 'Winter soup', 'category' => 'soup', 'tags' => ['schnell & gut'], 'created_at' => now()->subDay()]);
    $soup->ingredients()->make(['name' => 'Möhren'])->forceFill(['position' => 0])->save();
    $cake = recipeOf($erika, ['title' => 'apple cake', 'category' => 'baking', 'description' => '100% good']);
    recipeOf($erika, ['title' => 'Old'])->delete();
    $this->actingAs($erika)->putJson("/api/recipes/{$soup->id}/rating", ['stars' => 5]);

    $titles = fn (array $query) => array_column($this->actingAs($erika)->getJson('/api/recipes?'.http_build_query($query))->assertOk()->json('data'), 'title');
    expect($titles([]))->toBe(['apple cake', 'Winter soup'])
        ->and($titles(['sort' => 'stars']))->toBe(['Winter soup', 'apple cake'])
        ->and($titles(['sort' => 'title']))->toBe(['apple cake', 'Winter soup'])
        ->and($titles(['q' => 'möhr SOUP']))->toBe(['Winter soup'])
        ->and($titles(['q' => 'schnell']))->toBe(['Winter soup'])
        ->and($titles(['q' => 'möhren cake']))->toBe([])
        ->and($titles(['q' => '0%']))->toBe(['apple cake'])
        ->and($titles(['q' => '%']))->toBe(['apple cake'])
        ->and($titles(['category' => 'baking']))->toBe(['apple cake'])
        ->and($titles(['tag' => 'Schnell & gut']))->toBe(['Winter soup']);

    $this->actingAs($erika)->getJson('/api/recipes?sort=id;drop')->assertJsonValidationErrors('sort');
    $this->actingAs($erika)->get('/recipes?sort=nope')->assertOk()->assertSee('Winter soup');
    $this->actingAs($erika)->get('/recipes?q=zzz')->assertOk()->assertSee('No recipe matches');
    foreach (["' OR '1'='1", "'; DROP TABLE recipes; --", "1' UNION SELECT NULL--", '\\', '"'] as $payload) {
        $this->actingAs($erika)->getJson('/api/recipes?'.http_build_query(['q' => $payload, 'tag' => $payload]))->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($erika)->get('/recipes?'.http_build_query(['q' => $payload]))->assertOk();
    }
});

it('offers buttons only for categories with a recipe', function () {
    $erika = parentUser();
    $this->actingAs($erika)->post('/recipes', ['title' => 'Tea', 'category' => 'drink']);
    $this->post('/recipes', ['title' => 'Pasta', 'category' => 'main']);

    $this->get('/recipes?category=drink&q=tea')->assertOk()->assertSee('Tea')->assertDontSee('Pasta')
        ->assertSee('?category=main&amp;q=tea', false)->assertSee('name="category" value="drink"', false)
        ->assertSeeInOrder(['Main course', 'aria-current="true"', 'Drink'], false)->assertDontSee('Dessert');
});

it('reports changes and deletions since the last sync', function () {
    $erika = parentUser();
    $old = recipeOf($erika, ['updated_at' => now()->subHour()]);
    $gone = recipeOf($erika);
    $gone->delete();
    $since = '/api/recipes?'.http_build_query(['since' => now()->subMinute()->toIso8601String()]);

    $this->actingAs($erika)->getJson($since)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $gone->id);
    $this->actingAs($erika)->patchJson("/api/recipes/{$old->id}", ['ingredients' => [['name' => 'salt']]])->assertOk();
    $this->actingAs($erika)->getJson($since)->assertJsonCount(2, 'data');
});

it('replaces the photo and rejects files that are none', function () {
    $erika = parentUser();
    $recipe = recipeOf($erika);
    $url = "/api/recipes/{$recipe->id}/image";

    $first = $this->actingAs($erika)->post($url, ['image' => recipePhoto()], ['Accept' => 'application/json'])->json('data.image_url');
    $second = $this->actingAs($erika)->post($url, ['image' => recipePhoto()], ['Accept' => 'application/json'])->json('data.image_url');
    expect($second)->not->toBe($first)->and(Storage::disk('recipe-images')->allFiles())->toHaveCount(2);

    $fake = UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo 1;');
    $this->actingAs($erika)->post($url, ['image' => $fake], ['Accept' => 'application/json'])->assertJsonValidationErrors('image');
    $this->actingAs($erika)->post('/recipes', ['title' => 'Broken', 'image' => $fake])->assertSessionHasErrors('image');
    expect(Recipe::where('title', 'Broken')->exists())->toBeFalse();

    $this->actingAs($erika)->deleteJson($url)->assertOk()->assertJsonPath('data.image_url', null);
    expect(Storage::disk('recipe-images')->allFiles())->toBe([]);
});

it('exports recipes and removes them with the family', function () {
    $erika = parentUser();
    $recipe = recipeOf($erika, ['title' => 'Exported']);
    $this->actingAs($erika)->post("/api/recipes/{$recipe->id}/image", ['image' => recipePhoto()], ['Accept' => 'application/json'])->assertOk();

    $this->actingAs($erika)->getJson('/api/family/export')->assertOk()->assertJsonPath('modules.recipes.recipes.0.title', 'Exported');

    $family = Family::findOrFail($erika->member->family_id);
    $family->forceFill(['deletion_requested_at' => now()->subDays(Family::DELETION_GRACE_DAYS + 1)])->save();
    app(FamilyDataService::class)->purgeDueFamilies();
    expect(Recipe::withTrashed()->count())->toBe(0)->and(Storage::disk('recipe-images')->allFiles())->toBe([]);
});

it('stops at the family limit', function () {
    config(['familyos.limits.recipes' => 1]);
    $erika = parentUser();
    recipeOf($erika);
    $this->actingAs($erika)->postJson('/api/recipes', ['title' => 'One more'])->assertJsonValidationErrors('title');
});

it('sends people without a family to the form for one', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/recipes')->assertRedirect('/family/new');
    $this->actingAs($user)->get('/recipes/new')->assertRedirect('/family/new');
    $this->actingAs($user)->postJson('/api/recipes', ['title' => 'X'])->assertForbidden();
});

it('keeps ranges like 1–2 slices as an amount', function () {
    $erika = parentUser();
    $this->actingAs($erika)->post('/recipes', ['title' => 'Toast', 'ingredients_text' => '1-2 slices cheese'])->assertSessionHasNoErrors();
    $recipe = Recipe::firstOrFail();

    $this->get("/recipes/{$recipe->id}")->assertSee('>1–2 slices</span>', false);
    $this->getJson("/api/recipes/{$recipe->id}")->assertJsonPath('data.ingredients.0.amount', 1)->assertJsonPath('data.ingredients.0.amount_max', 2);

    // Unchanged lines of the form and the API both keep the range.
    $this->put("/recipes/{$recipe->id}", ['ingredients_text' => $recipe->ingredients[0]->line()]);
    expect($recipe->fresh()->ingredients[0]->line())->toBe('1–2 slices cheese');
    $this->patchJson("/api/recipes/{$recipe->id}", ['ingredients' => [['amount' => 2, 'amount_max' => 3, 'name' => 'eggs']]])->assertOk()
        ->assertJsonPath('data.ingredients.0.amount_max', 3);
});

it('turns ranges stored as text into amounts', function () {
    $this->actingAs(parentUser())->post('/recipes', ['title' => 'Toast', 'ingredients_text' => "salt\n7-Up"]);
    $recipe = Recipe::firstOrFail();
    $recipe->ingredients()->make(['name' => '1–2 Scheiben Käse', 'note' => 'mild'])->forceFill(['position' => 2])->save();
    $migration = require database_path('migrations/2026_12_31_000005_add_amount_ranges_to_recipe_ingredients.php');
    $migration->down();
    $migration->up();

    expect($recipe->fresh()->ingredients->map->line()->all())->toBe(['salt', '7-Up', '1–2 Scheiben Käse (mild)'])
        ->and($recipe->fresh()->ingredients[2])->unit->toBe('Scheiben')->name->toBe('Käse')->amount_max->toBe('2.00');
});

it('offers a way back on every recipe page', function () {
    $this->actingAs(parentUser())->post('/recipes', ['title' => 'Toast']);
    $recipe = Recipe::firstOrFail();

    foreach (["/recipes/{$recipe->id}", '/recipes/new', '/recipes/import'] as $page) {
        $this->get($page)->assertSee('Back to the recipes')->assertSee('data-recipes-back', false);
    }
    $this->get("/recipes/{$recipe->id}/edit")->assertSee('Back to the recipe')->assertDontSee('Back to the recipes');
});
