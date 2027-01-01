<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecipeRequest;
use App\Http\Requests\TaskImageRequest;
use App\Http\Resources\RecipeResource;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Recipes\Import\RecipeImportService;
use App\Services\Recipes\RecipeFilter;
use App\Services\Recipes\RecipeImageService;
use App\Services\Recipes\RecipeService;
use App\Services\Recipes\RecipeShoppingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RecipeController extends Controller
{
    public function __construct(private RecipeService $recipes) {}

    /**
     * Recipes of the own family. With ?since=<ISO 8601> only changes since
     * then, including deleted recipes (deleted_at set), for offline sync.
     * Optional: ?q=, ?category=, ?tag=, ?sort=newest|stars|title.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['since' => ['sometimes', 'date'], ...RecipeFilter::rules()]);

        $query = $this->recipes->list($this->user($request), RecipeFilter::fromArray($data))->with(['ingredients', 'raters']);

        if (isset($data['since'])) {
            $query->withTrashed()->where('updated_at', '>', $data['since']);
        }

        return RecipeResource::collection($query->get())
            ->additional(['meta' => ['server_time' => now()->toIso8601String()]]);
    }

    public function show(Request $request, Recipe $recipe, RecipeShoppingService $shopping): RecipeResource
    {
        $this->recipes->sameFamily($this->user($request), $recipe);

        return (new RecipeResource($recipe))->withShopping($shopping->preselected($recipe));
    }

    public function store(RecipeRequest $request, RecipeImportService $imports): JsonResponse
    {
        $recipe = $imports->saveRecipe($this->user($request), $request->recipeData(), $request->photo(), $request->importId(), $request->boolean('remove_image'));

        return (new RecipeResource($recipe))->response()->setStatusCode($recipe->wasRecentlyCreated ? 201 : 200);
    }

    public function update(RecipeRequest $request, Recipe $recipe): RecipeResource
    {
        return new RecipeResource($this->recipes->update($this->user($request), $recipe, $request->recipeData()));
    }

    public function destroy(Request $request, Recipe $recipe): Response
    {
        $this->recipes->delete($this->user($request), $recipe);

        return response()->noContent();
    }

    public function rate(Request $request, Recipe $recipe): RecipeResource
    {
        $data = $request->validate(['stars' => ['required', 'integer', 'between:1,5']]);

        return new RecipeResource($this->recipes->rate($this->user($request), $recipe, (int) $data['stars']));
    }

    public function unrate(Request $request, Recipe $recipe): RecipeResource
    {
        return new RecipeResource($this->recipes->rate($this->user($request), $recipe, null));
    }

    /** Puts the given ingredients on the shopping list. */
    public function shop(Request $request, Recipe $recipe, RecipeShoppingService $shopping): JsonResponse
    {
        $data = $request->validate(RecipeShoppingService::rules());

        return response()->json(['data' => ['added' => $shopping->add($this->user($request), $recipe, $data['ingredient_ids'])]]);
    }

    public function image(Request $request, Recipe $recipe, string $size, RecipeImageService $images): BinaryFileResponse
    {
        $this->recipes->sameFamily($this->user($request), $recipe);

        return TaskImageController::download($images->file($recipe, $size));
    }

    public function storeImage(Request $request, Recipe $recipe): RecipeResource
    {
        $request->validate(['image' => TaskImageRequest::imageRules()]);
        /** @var UploadedFile $photo */
        $photo = $request->file('image');

        return new RecipeResource($this->recipes->setPhoto($this->user($request), $recipe, $photo));
    }

    public function destroyImage(Request $request, Recipe $recipe): RecipeResource
    {
        return new RecipeResource($this->recipes->removePhoto($this->user($request), $recipe));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
