<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\AppTokenService;
use App\Services\Auth\ReviewAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Sign-in with the fixed code for app reviews (ReviewAccess); one answer for everything that does not fit. */
class ReviewLoginController extends Controller
{
    public function store(Request $request, ReviewAccess $review, AppTokenService $tokens): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'code' => ['required', 'string', 'max:100'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $user = $review->verify($data['email'], $data['code'])
            ?? throw ValidationException::withMessages(['code' => __('Email and code do not match. Only test accounts have a code; everyone else signs in with a link.')]);

        return response()->json(['data' => ['token' => $tokens->issue($user, $data['device_name'])]], 201)->header('Cache-Control', 'no-store');
    }
}
