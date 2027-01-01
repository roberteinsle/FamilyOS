<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShoppingItemRequest;
use App\Models\User;
use App\Services\Shopping\ShoppingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ShoppingController extends Controller
{
    public function __construct(private ShoppingService $shopping) {}

    /** The whole list with the family's products and the catalog; small enough to always send at once. */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['data' => $this->shopping->overview($user)]);
    }

    public function update(ShoppingItemRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['data' => $this->shopping->update($user, $request->change())]);
    }

    public function finish(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate(['id' => ['required', 'uuid']]);

        return response()->json(['data' => ['id' => $data['id'], 'bought' => $this->shopping->finishTrip($user, $data['id'])]]);
    }

    public function undo(Request $request, string $trip): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->shopping->undoTrip($user, $trip);

        return response()->noContent();
    }
}
