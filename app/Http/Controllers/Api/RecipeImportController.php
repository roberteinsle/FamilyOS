<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecipeImportRequest;
use App\Http\Resources\RecipeImportResource;
use App\Models\User;
use App\Services\Ai\AiConsentService;
use App\Services\Auth\AppTokenService;
use App\Services\Recipes\Import\RecipeImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Reading a recipe from a link, text or photo; poll show() until the status is ready or failed. */
class RecipeImportController extends Controller
{
    public function __construct(private RecipeImportService $imports) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $this->user($request);

        return RecipeImportResource::collection($this->imports->open($user))
            ->additional(['meta' => ['ai_available' => $this->imports->aiAvailable($user)]]);
    }

    public function store(RecipeImportRequest $request, AppTokenService $tokens, AiConsentService $consent): JsonResponse
    {
        $user = $this->user($request);
        // In the browser the notice stands next to the button; apps ask once per person and provider.
        $isApp = $tokens->current($user) !== null;
        $useAi = ! $isApp || $consent->allowsImport($user, $request->boolean('can_ask_ai_consent'));
        $import = $this->imports->start($user, $request->importData(), $request->photo(), notify: $isApp, useAi: $useAi);

        return (new RecipeImportResource($import))->response()->setStatusCode(202);
    }

    public function show(Request $request, string $import): RecipeImportResource
    {
        return new RecipeImportResource($this->imports->find($this->user($request), $import));
    }

    /** The picture found with the recipe, shown before it is saved. */
    public function image(Request $request, string $import): Response
    {
        return response($this->imports->image($this->user($request), $import), 200, [
            'Content-Type' => 'image/webp',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function destroy(Request $request, string $import): Response
    {
        $this->imports->delete($this->user($request), $import);

        return response()->noContent();
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
