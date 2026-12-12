<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PasskeyResource;
use App\Models\User;
use App\Services\Auth\PasskeyService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PasskeyController extends Controller
{
    public function index(Request $request, PasskeyService $passkeys): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return PasskeyResource::collection($passkeys->forUser($user));
    }
}
