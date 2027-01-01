<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AppTokenService;
use App\Services\Push\AppPushDeviceService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Sanctum\PersonalAccessToken;

/** Push notifications for the signed-in iPhone app making the request. */
class AppPushDeviceController extends Controller
{
    public function __construct(private AppPushDeviceService $devices, private AppTokenService $tokens) {}

    public function update(Request $request): Response
    {
        $data = $request->validate([
            // Hex from Apple; it becomes part of a URL.
            'device_token' => ['required', 'string', 'regex:/\A[A-Fa-f0-9]{64,200}\z/'],
        ]);
        /** @var User $user */
        $user = $request->user();
        $this->devices->register($user, $this->app($user), $data['device_token']);

        return response()->noContent();
    }

    public function destroy(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->devices->unregister($this->app($user));

        return response()->noContent();
    }

    /** Browsers have no app token; they use /push-subscriptions. */
    private function app(User $user): PersonalAccessToken
    {
        return $this->tokens->current($user) ?? abort(403);
    }
}
