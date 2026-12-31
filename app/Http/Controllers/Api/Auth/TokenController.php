<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppTokenResource;
use App\Models\User;
use App\Services\Auth\AppTokenService;
use App\Support\SecureToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/** Signed-in native apps: exchange a link for a token, list, sign out. */
class TokenController extends Controller
{
    /** The link token comes in the body, not in the path, so it stays out of access logs. */
    public function store(Request $request, AppTokenService $tokens): JsonResponse
    {
        $data = $request->validate([
            // Format check before any query runs.
            'token' => ['required', 'string', 'regex:/\A'.SecureToken::PATTERN.'\z/'],
            'code_verifier' => ['required', 'string', 'regex:/\A[A-Za-z0-9._~-]{43,128}\z/'],
            'device_name' => ['required', 'string', 'max:100'],
            'age_confirmed' => ['sometimes', 'boolean'],
        ]);

        $result = $tokens->exchange($data['token'], $data['code_verifier'], $data['device_name'], $request->boolean('age_confirmed'));

        if ($result === null) {
            return response()->json(['message' => __('This link is no longer valid')], 410);
        }

        return response()->json(['data' => ['token' => $result['token']]], 201)->header('Cache-Control', 'no-store');
    }

    public function index(Request $request, AppTokenService $tokens): AnonymousResourceCollection
    {
        return AppTokenResource::collection($tokens->forUser($this->user($request)));
    }

    /** Signs out this client: an app loses its token, the PWA its session. */
    public function destroyCurrent(Request $request, AppTokenService $tokens): Response
    {
        $user = $this->user($request);
        $current = $tokens->current($user);

        if ($current !== null) {
            $tokens->revoke($user, (int) $current->getKey());
        } elseif ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }

    public function destroy(Request $request, string $appToken, AppTokenService $tokens): Response
    {
        abort_unless($tokens->revoke($this->user($request), (int) $appToken), 404);

        return response()->noContent();
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
