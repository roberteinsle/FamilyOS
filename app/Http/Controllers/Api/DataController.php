<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FamilyResource;
use App\Models\User;
use App\Services\Family\FamilyDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/** Export and deletion through the API (native apps, #24). */
class DataController extends Controller
{
    public function __construct(private FamilyDataService $data) {}

    public function export(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json($this->data->export($user), 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function destroyAccount(Request $request): Response
    {
        $request->validate(['confirmation' => ['required', 'string', 'max:255']]);
        /** @var User $user */
        $user = $request->user();
        $this->data->deleteAccount($user, $request->string('confirmation')->toString());

        // PWA: end the session cookie too (tokens are gone with the account).
        if ($request->hasSession()) {
            // Not logout(): it would save the deleted user again to rotate its remember token.
            Auth::guard('web')->forgetUser();
            $request->session()->invalidate();
        }

        return response()->noContent();
    }

    public function requestFamilyDeletion(Request $request): FamilyResource
    {
        $request->validate(['confirmation' => ['required', 'string', 'max:255']]);
        /** @var User $user */
        $user = $request->user();

        return new FamilyResource($this->data->requestFamilyDeletion($user, $request->string('confirmation')->toString()));
    }

    public function cancelFamilyDeletion(Request $request): FamilyResource
    {
        /** @var User $user */
        $user = $request->user();

        return new FamilyResource($this->data->cancelFamilyDeletion($user));
    }
}
