<?php

use App\Models\Family;
use App\Models\Member;
use App\Models\ShoppingItem;
use App\Models\ShoppingProduct;
use App\Models\User;
use App\Modules\Contracts\ShoppingListSink;
use App\Services\Family\FamilyDataService;
use App\Services\Shopping\ShoppingCatalog;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

function put(User $user, array $data)
{
    return test()->actingAs($user)->putJson('/api/shopping/items', $data);
}

/** @return Collection<string, array<string, mixed>> products by name */
function shoppingProducts(User $user): Collection
{
    return collect(test()->actingAs($user)->getJson('/api/shopping')->assertOk()->json('data.products'))->keyBy('name');
}

/** Buys the product on each of these days (days ago, oldest first). */
function boughtOn(User $user, string $name, array $daysAgo): void
{
    foreach ($daysAgo as $days) {
        test()->travelTo(now()->subDays($days), function () use ($user, $name) {
            put($user, ['name' => $name, 'quantity' => 1, 'got' => true])->assertOk();
            test()->actingAs($user)->postJson('/api/shopping/trips', ['id' => (string) Str::uuid()])->assertOk()->assertJsonPath('data.bought', 1);
        });
    }
}

it('shows the page with a starter list for a new family', function () {
    $erika = parentUser();

    $this->actingAs($erika)->get('/shopping')->assertOk()->assertSee('The list is empty.')->assertSee('id="shopping"', false);

    $products = shoppingProducts($erika);
    expect($products['Toilet paper'])->toMatchArray(['category' => 'household', 'starter' => true, 'quantity' => null, 'due' => false])
        ->and(ShoppingProduct::count())->toBe(0);
});

it('asks for a sign-in and a family', function () {
    $this->get('/shopping')->assertRedirect('/login');
    $this->getJson('/api/shopping')->assertUnauthorized();
    $this->putJson('/api/shopping/items', ['name' => 'Milk', 'quantity' => 1])->assertUnauthorized();
    $this->actingAs(User::factory()->create())->get('/shopping')->assertRedirect('/family/new');
});

it('sets the amount, remembers shop and brand and takes a product off again', function () {
    $erika = parentUser();

    put($erika, ['name' => '  toilet   paper ', 'quantity' => 1, 'shop' => 'Aldi'])->assertOk()
        ->assertJsonPath('data.name', 'toilet paper')->assertJsonPath('data.category', 'household');
    put($erika, ['name' => 'Toilet Paper', 'quantity' => 2])->assertOk()
        ->assertJsonPath('data.quantity', 2)->assertJsonPath('data.shop', 'Aldi');
    put($erika, ['name' => 'toilet paper', 'quantity' => 0])->assertOk()->assertJsonPath('data.quantity', null);

    expect(ShoppingProduct::count())->toBe(1)->and(ShoppingItem::count())->toBe(0);
    put($erika, ['name' => 'toilet paper', 'quantity' => 1, 'brand' => 'Example'])
        ->assertJsonPath('data.shop', 'Aldi')->assertJsonPath('data.brand', 'Example');
    put($erika, ['name' => 'toilet paper', 'shop' => null])->assertJsonPath('data.shop', null)->assertJsonPath('data.quantity', 1);
    expect(shoppingProducts($erika))->not->toHaveKey('Toilet paper');
});

it('still knows the shop of the last time, however a product gets back on the list', function (Closure $gone, Closure $back) {
    $erika = parentUser();
    put($erika, ['name' => 'Toilet paper', 'quantity' => 1]);
    put($erika, ['name' => 'Toilet paper', 'shop' => 'Aldi', 'brand' => 'Example']);
    $gone($erika);
    expect(ShoppingItem::whereNull('bought_at')->count())->toBe(0);

    $this->travel(5)->days();
    $back($erika);

    expect(shoppingProducts($erika)['Toilet paper'])->toMatchArray(['quantity' => 1, 'got' => false, 'shop' => 'Aldi', 'brand' => 'Example']);
})->with([
    'bought' => function (User $user) {
        put($user, ['name' => 'Toilet paper', 'got' => true]);
        test()->postJson('/api/shopping/trips', ['id' => (string) Str::uuid()])->assertJsonPath('data.bought', 1);
    },
    'taken off the list' => fn (User $user) => put($user, ['name' => 'Toilet paper', 'quantity' => 0]),
    'no longer suggested' => fn (User $user) => put($user, ['name' => 'Toilet paper', 'hidden' => true]),
])->with([
    'tapped' => fn (User $user) => put($user, ['name' => 'Toilet paper', 'quantity' => 1, 'got' => false]),
    'typed in lower case' => fn (User $user) => put($user, ['name' => 'toilet paper', 'quantity' => 1, 'got' => false]),
    'from a recipe' => fn (User $user) => app(ShoppingListSink::class)->add($user->member->family, $user->member, [['name' => 'toilet paper', 'quantity' => '1']]),
]);

it('keeps a product among the suggestions that was taken off the list before it was bought', function () {
    $erika = parentUser();
    put($erika, ['name' => 'Toilet paper', 'quantity' => 1, 'shop' => 'Aldi']);
    put($erika, ['name' => 'Toilet paper', 'quantity' => 0]);

    expect(shoppingProducts($erika)['Toilet paper'])->toMatchArray(['starter' => true, 'shop' => 'Aldi', 'quantity' => null]);

    boughtOn($erika, 'Toilet paper', [3]);
    expect(shoppingProducts($erika)['Toilet paper']['starter'])->toBeFalse();
});

it('can replay every change', function () {
    $erika = parentUser();
    $trip = (string) Str::uuid();

    foreach ([1, 2] as $_) {
        put($erika, ['name' => 'Milk', 'quantity' => 3, 'got' => true])->assertJsonPath('data.quantity', 3)->assertJsonPath('data.got', true);
    }
    foreach ([1, 2] as $_) {
        $this->postJson('/api/shopping/trips', ['id' => $trip])->assertOk()->assertJsonPath('data.bought', 1);
    }
    expect(ShoppingItem::whereNotNull('bought_at')->count())->toBe(1)
        ->and(shoppingProducts($erika)['Milk'])->toMatchArray(['quantity' => null, 'got' => false, 'times_bought' => 1, 'days_since' => 0]);

    foreach ([1, 2] as $_) {
        $this->deleteJson("/api/shopping/trips/{$trip}")->assertNoContent();
    }
    expect(shoppingProducts($erika)['Milk'])->toMatchArray(['quantity' => 3, 'got' => true, 'times_bought' => 0]);

    // Ticking or removing something that is gone creates nothing.
    put($erika, ['name' => 'Never there', 'got' => true])->assertOk()->assertJsonPath('data', null);
    put($erika, ['name' => 'Never there', 'quantity' => 0])->assertOk()->assertJsonPath('data', null);
    expect(ShoppingProduct::count())->toBe(1);
});

it('finishes only what is in the trolley', function () {
    $erika = parentUser();
    put($erika, ['name' => 'Milk', 'quantity' => 1, 'got' => true]);
    put($erika, ['name' => 'Bread', 'quantity' => 1]);

    $this->actingAs($erika)->post('/shopping/trips')->assertRedirect('/shopping');

    $products = shoppingProducts($erika);
    expect($products['Milk']['quantity'])->toBeNull()->and($products['Bread']['quantity'])->toBe(1);
});

it('does not take a trip back onto something that is on the list anew', function () {
    $erika = parentUser();
    $trip = (string) Str::uuid();
    put($erika, ['name' => 'Milk', 'quantity' => 1, 'got' => true]);
    $this->postJson('/api/shopping/trips', ['id' => $trip]);
    put($erika, ['name' => 'Milk', 'quantity' => 5]);

    $this->deleteJson("/api/shopping/trips/{$trip}")->assertNoContent();

    expect(shoppingProducts($erika)['Milk'])->toMatchArray(['quantity' => 5, 'got' => false, 'times_bought' => 1]);
});

it('suggests what is due again by the rhythm of past purchases', function (array $daysAgo, bool $due) {
    $erika = parentUser();
    boughtOn($erika, 'Salami', $daysAgo);

    expect(shoppingProducts($erika)['Salami'])->toMatchArray(['due' => $due, 'times_bought' => count($daysAgo), 'days_since' => end($daysAgo)]);
})->with([
    'weekly, a week ago' => [[21, 14, 7], true],
    'weekly, just bought' => [[16, 9, 2], false],
    'bought once' => [[30], false],
    'not wanted for a long time' => [[120, 113, 106], false],
]);

it('no longer suggests a hidden product until it is added again', function () {
    $erika = parentUser();
    put($erika, ['name' => 'Milk', 'quantity' => 1]);

    put($erika, ['name' => 'Milk', 'hidden' => true])->assertOk()->assertJsonPath('data', null);
    expect(shoppingProducts($erika))->not->toHaveKey('Milk')->and(ShoppingItem::count())->toBe(0);

    put($erika, ['name' => 'Milk', 'quantity' => 1])->assertJsonPath('data.quantity', 1);
    expect(shoppingProducts($erika))->toHaveKey('Milk');
});

it('lets children do everything and keeps families apart', function () {
    $erika = parentUser();
    $child = User::factory()->create();
    Member::factory()->child()->withUser($child)->create(['family_id' => $erika->member->family_id]);
    $stranger = User::factory()->create();
    Member::factory()->withUser($stranger)->create();
    $trip = (string) Str::uuid();

    put($child, ['name' => 'Secret sweets', 'quantity' => 2, 'shop' => 'Corner shop'])->assertOk();
    expect(shoppingProducts($erika)['Secret sweets']['quantity'])->toBe(2);
    put($child, ['name' => 'Secret sweets', 'got' => true])->assertOk();
    $this->actingAs($child)->postJson('/api/shopping/trips', ['id' => $trip])->assertJsonPath('data.bought', 1);

    $this->actingAs($stranger)->getJson('/api/shopping')->assertOk()->assertDontSee('Secret sweets')->assertDontSee('Corner shop');
    $this->actingAs($stranger)->deleteJson("/api/shopping/trips/{$trip}")->assertNoContent();
    put($stranger, ['name' => 'Secret sweets', 'quantity' => 0])->assertJsonPath('data', null);
    expect(shoppingProducts($erika)['Secret sweets']['times_bought'])->toBe(1);
});

it('checks every field', function (array $data, string $field) {
    put(parentUser(), ['name' => 'Milk', 'quantity' => 1, ...$data])->assertUnprocessable()->assertJsonValidationErrors($field);
    expect(ShoppingProduct::count())->toBe(0);
})->with([
    [['name' => ' '], 'name'],
    [['name' => str_repeat('a', 101)], 'name'],
    [['name' => ['x']], 'name'],
    [['quantity' => 100], 'quantity'],
    [['quantity' => -1], 'quantity'],
    [['shop' => str_repeat('a', 41)], 'shop'],
    [['category' => 'weapons'], 'category'],
    [['got' => 'maybe'], 'got'],
]);

it('treats SQL and HTML in names as text', function (string $name) {
    $erika = parentUser();
    put($erika, ['name' => $name, 'quantity' => 1, 'shop' => mb_substr($name, 0, 40)])->assertOk()->assertJsonPath('data.name', $name);

    $this->actingAs($erika)->get('/shopping')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    expect(ShoppingProduct::count())->toBe(1);
})->with(["' OR '1'='1", "'; DROP TABLE shopping_products; --", "1' UNION SELECT NULL--", '<script>alert(1)</script>']);

it('stops at the limit of products but still changes known ones', function () {
    config(['familyos.limits.shopping_products' => 1]);
    $erika = parentUser();

    put($erika, ['name' => 'Milk', 'quantity' => 1])->assertOk();
    put($erika, ['name' => 'Bread', 'quantity' => 1])->assertUnprocessable();
    put($erika, ['name' => 'Milk', 'quantity' => 2])->assertOk();
});

it('works with plain forms and shows the open number on the home page', function () {
    $erika = parentUser();
    $this->actingAs($erika)->put('/shopping/items', ['name' => 'Milk', 'quantity' => '2'])->assertRedirect('/shopping');
    $this->actingAs($erika)->put('/shopping/items', ['name' => 'Milk', 'got' => '1'])->assertRedirect('/shopping');
    put($erika, ['name' => 'Bread', 'quantity' => 1]);

    $this->actingAs($erika)->get('/')->assertOk()->assertSee('still to buy')->assertSee(route('shopping.index'));
    expect(ShoppingItem::whereNull('got_at')->count())->toBe(1);
});

it('adds items of other modules and merges them with the list', function () {
    $erika = parentUser();
    $family = $erika->member->family;
    put($erika, ['name' => 'Onions', 'quantity' => 1, 'shop' => 'Market']);

    app(ShoppingListSink::class)->add($family, $erika->member, [
        ['name' => 'onions', 'quantity' => '2'],
        ['name' => 'Flour', 'quantity' => '500 g'],
        ['name' => 'Salt', 'quantity' => null],
        ['name' => ' ', 'quantity' => '1'],
    ]);
    app(ShoppingListSink::class)->add($family, $erika->member, [['name' => 'Flour', 'quantity' => '250 g']]);

    $products = shoppingProducts($erika);
    expect($products['Onions'])->toMatchArray(['quantity' => 3, 'shop' => 'Market'])
        ->and($products['Flour'])->toMatchArray(['quantity' => 1, 'note' => '500 g + 250 g', 'category' => 'pantry'])
        ->and($products['Salt'])->toMatchArray(['quantity' => 1, 'note' => null]);
});

it('exports and deletes the list with the family', function () {
    $erika = parentUser();
    $family = $erika->member->family;
    boughtOn($erika, 'Milk', [3]);
    put($erika, ['name' => 'Milk', 'quantity' => 2, 'shop' => 'Aldi']);

    $export = json_encode(app(FamilyDataService::class)->export($erika));
    expect($export)->toContain('"Milk"')->toContain('"purchases"')->toContain('"Aldi"');

    Family::whereKey($family->id)->forceDelete();
    expect(ShoppingProduct::count())->toBe(0)->and(ShoppingItem::count())->toBe(0);
});

it('has a complete catalog in every language', function (string $locale) {
    app()->setLocale($locale);
    $entries = collect(app(ShoppingCatalog::class)->without([]));

    expect($entries->count())->toBeGreaterThan(80)
        ->and($entries->pluck('name')->map(ShoppingCatalog::key(...))->duplicates()->all())->toBe([])
        ->and($entries->pluck('category')->diff(ShoppingProduct::CATEGORIES)->all())->toBe([])
        ->and($entries->where('name', '')->all())->toBe([])
        ->and($entries->where('starter', true)->count())->toBeGreaterThan(5);
})->with(['en', 'de', 'fr', 'es']);
