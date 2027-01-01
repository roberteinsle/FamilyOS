<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\AppChallengeRequest;
use App\Http\Requests\AppMagicLinkRequest;
use App\Services\Access\AccessRequestService;
use App\Services\Auth\MagicLinkService;
use App\Services\Family\InvitationService;
use Illuminate\Http\JsonResponse;

use function Illuminate\Support\defer;

/** Sign-in links for native apps: by email address or from an invitation. */
class MagicLinkController extends Controller
{
    public function store(AppMagicLinkRequest $request, MagicLinkService $magicLinks): JsonResponse
    {
        $email = $request->email();
        $challenge = $request->challenge();
        $locale = app()->getLocale();

        // Lookup and mail happen after the response: same answer and timing for every address.
        defer(fn () => $magicLinks->request($email, $locale, appChallenge: $challenge));

        return $this->sent();
    }

    public function invitation(AppChallengeRequest $request, string $token, InvitationService $invitations, AccessRequestService $requests, MagicLinkService $magicLinks): JsonResponse
    {
        // Into a family, or to this instance.
        $invitation = $invitations->findOpen($token);
        $email = $invitation !== null ? $invitation->email : $requests->findInvited($token)?->email;

        if ($email === null) {
            return response()->json(['message' => __('This invitation is no longer valid')], 410);
        }

        $challenge = $request->challenge();
        $locale = app()->getLocale();
        defer(fn () => $magicLinks->request($email, $locale, $invitation, $challenge));

        return $this->sent();
    }

    private function sent(): JsonResponse
    {
        return response()->json(['data' => ['expires_in_minutes' => (int) config('familyos.magic_link_ttl')]], 202);
    }
}
