<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\TaskImageController;
use App\Http\Requests\RecipeRequest;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Recipes\Import\RecipeImportService;
use App\Services\Recipes\RecipeFilter;
use App\Services\Recipes\RecipeImageService;
use App\Services\Recipes\RecipeService;
use App\Services\Recipes\RecipeShoppingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Recipe pages: list, one recipe and its form (plain forms, no JavaScript needed). */
class RecipeController extends Controller
{
    public const PER_PAGE = 24;

    public function __construct(private RecipeService $recipes, private RecipeImportService $imports) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $this->user($request);
        $member = $user->member()->with('family')->first();

        if ($member === null) {
            return redirect()->route('family.create');
        }

        // Invalid filter values fall back to the full list instead of an error page.
        $validator = Validator::make($request->only(['q', 'category', 'tag', 'sort']), RecipeFilter::rules());
        $filter = RecipeFilter::fromArray($validator->fails() ? [] : $validator->validated());

        return view('recipes.index', [
            'family' => $member->family,
            'filter' => $filter,
            'categories' => $this->recipes->categories($user),
            'recipes' => $this->recipes->list($user, $filter)->with('raters')->paginate(self::PER_PAGE)->withQueryString(),
            'tags' => $this->recipes->tags($user),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->user($request)->member()->exists()) {
            return redirect()->route('family.create');
        }

        // Filled from a link, text or photo (RecipeImportService); still unsaved.
        $import = $request->query('import');
        $import = is_string($import) && Str::isUuid($import) ? $this->imports->find($this->user($request), $import) : null;

        return view('recipes.form', [
            'recipe' => $import !== null ? $this->imports->asRecipe($import) : new Recipe(['category' => 'main']),
            'import' => $import,
        ]);
    }

    public function store(RecipeRequest $request): RedirectResponse
    {
        $recipe = $this->imports->saveRecipe($this->user($request), $request->recipeData(), $request->photo(), $request->importId(), $request->boolean('remove_image'));

        return redirect()->route('recipes.show', $recipe)->with('status', 'recipe-saved');
    }

    public function show(Request $request, Recipe $recipe, RecipeShoppingService $shopping): View
    {
        $me = $this->recipes->sameFamily($this->user($request), $recipe);

        return view('recipes.show', ['me' => $me, 'recipe' => $recipe, 'mayChange' => RecipeService::canChange($me, $recipe), 'preselected' => $shopping->preselected($recipe)]);
    }

    public function edit(Request $request, Recipe $recipe): View
    {
        $this->recipes->mayChange($this->user($request), $recipe);

        return view('recipes.form', ['recipe' => $recipe]);
    }

    public function update(RecipeRequest $request, Recipe $recipe): RedirectResponse
    {
        $user = $this->user($request);
        $this->recipes->update($user, $recipe, $request->recipeData(), $request->photo());

        if ($request->boolean('remove_image') && $request->photo() === null) {
            $this->recipes->removePhoto($user, $recipe);
        }

        return redirect()->route('recipes.show', $recipe)->with('status', 'recipe-saved');
    }

    public function destroy(Request $request, Recipe $recipe): RedirectResponse
    {
        $this->recipes->delete($this->user($request), $recipe);

        return redirect()->route('recipes.index')->with('status', 'recipe-deleted');
    }

    /** The star that is already chosen removes the rating again. */
    public function rate(Request $request, Recipe $recipe): RedirectResponse
    {
        $data = $request->validate(['stars' => ['required', 'integer', 'between:0,5']]);
        $this->recipes->rate($this->user($request), $recipe, (int) $data['stars'] ?: null);

        return redirect()->route('recipes.show', $recipe);
    }

    /** Puts the ticked ingredients on the shopping list. */
    public function shop(Request $request, Recipe $recipe, RecipeShoppingService $shopping): RedirectResponse
    {
        $data = $request->validate(RecipeShoppingService::rules(), ['ingredient_ids.required' => __('Tick at least one ingredient.')]);
        $count = $shopping->add($this->user($request), $recipe, $data['ingredient_ids']);

        return redirect()->route('recipes.show', $recipe)->with('shopping-added', $count);
    }

    public function image(Request $request, Recipe $recipe, string $size, RecipeImageService $images): BinaryFileResponse
    {
        $this->recipes->sameFamily($this->user($request), $recipe);

        return TaskImageController::download($images->file($recipe, $size));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
