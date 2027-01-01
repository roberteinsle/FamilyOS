<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Access\AccessRequestService;
use App\Services\Auth\MagicLinkService;
use App\Services\Family\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

use function Illuminate\Support\defer;

/**
 * The link from an invitation mail, into a family or to this instance
 * (AccessRequestService). GET shows what it is for and a button;
 * POST sends a magic link to the invited address (mail scanners only GET).
 */
class InvitationController extends Controller
{
    public function show(string $token, InvitationService $invitations, AccessRequestService $requests): Response
    {
        $invitation = $invitations->findOpen($token);

        if ($invitation === null) {
            return $requests->findInvited($token) === null
                ? response()->view('auth.invitation-invalid', status: 410)
                : response()->view('auth.access-invitation', ['token' => $token]);
        }

        return response()->view('auth.invitation', [
            'token' => $token,
            'familyName' => $invitation->family->name,
            'memberName' => $invitation->member->name,
        ]);
    }

    public function send(string $token, InvitationService $invitations, AccessRequestService $requests, MagicLinkService $magicLinks): RedirectResponse|Response
    {
        $invitation = $invitations->findOpen($token);

        $email = $invitation !== null ? $invitation->email : $requests->findInvited($token)?->email;

        if ($email === null) {
            return response()->view('auth.invitation-invalid', status: 410);
        }

        $locale = app()->getLocale();
        defer(fn () => $magicLinks->request($email, $locale, $invitation));

        return redirect()->route('login')->with('status', 'link-sent');
    }
}
