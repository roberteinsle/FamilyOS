<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FamilyResource;
use App\Http\Resources\MemberResource;
use App\Models\User;
use App\Services\Ai\AiConsentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MeController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->member()->with('family')->first();

        return response()->json([
            'data' => [
                'email' => $user->email,
                'locale' => $user->locale,
                'member' => $member ? new MemberResource($member) : null,
                'family' => $member ? new FamilyResource($member->family) : null,
                'ai' => app(AiConsentService::class)->statusFor($user),
            ],
        ]);
    }

    /** Whether what this person shares from an app may go to the family's AI provider. */
    public function aiConsent(Request $request, AiConsentService $consent): JsonResponse
    {
        $data = $request->validate([
            'provider' => ['required', 'string', 'max:40'],
            'allowed' => ['required', 'boolean'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $consent->answer($user, $data['provider'], $request->boolean('allowed'));

        return $this->show($request);
    }

    /** Account settings: the language of the app and of mails. */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys((array) config('familyos.locales')))],
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->update($data);

        return $this->show($request);
    }
}
