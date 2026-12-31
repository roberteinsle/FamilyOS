<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FamilyAiRequest;
use App\Http\Resources\FamilyAiSettingsResource;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Services\Ai\AiProviders;
use App\Services\Ai\FamilyAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The family's own AI key (parents only). The key itself is never returned. */
class FamilyAiController extends Controller
{
    public function __construct(private FamilyAiService $ai, private AiProviders $providers) {}

    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $settings = $this->ai->settingsFor($user);

        return response()->json([
            'data' => $settings ? (new FamilyAiSettingsResource($settings))->resolve() : null,
            'meta' => ['providers' => array_values(array_map(
                fn (AiProvider $provider) => ['key' => $provider->key(), 'name' => $provider->name(), 'console' => $provider->console()],
                $this->providers->all(),
            ))],
        ]);
    }

    public function update(FamilyAiRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return (new FamilyAiSettingsResource($this->ai->save($user, $request->string('provider', 'anthropic')->toString(), $request->string('api_key')->toString())))->response()->setStatusCode(200);
    }

    public function destroy(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->ai->delete($user);

        return response()->noContent();
    }

    public function test(Request $request): FamilyAiSettingsResource
    {
        /** @var User $user */
        $user = $request->user();

        return new FamilyAiSettingsResource($this->ai->test($user));
    }
}
