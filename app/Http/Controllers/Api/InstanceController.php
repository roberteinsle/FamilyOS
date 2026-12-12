<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Instance\InstanceService;
use Illuminate\Http\JsonResponse;

/** Public facts about this instance: what a native app needs before sign-in. */
class InstanceController extends Controller
{
    public function __invoke(InstanceService $instance): JsonResponse
    {
        return response()->json(['data' => $instance->info()]);
    }
}
