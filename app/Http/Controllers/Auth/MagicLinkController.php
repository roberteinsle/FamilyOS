<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\LoginSession;
use App\Services\Auth\MagicLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class MagicLinkController extends Controller
{
    /** GET only shows a confirmation button: mail scanners open links in advance. */
    public function show(string $token, MagicLinkService $magicLinks): Response
    {
        $link = $magicLinks->findUsable($token);

        if ($link === null) {
            return response()->view('auth.link-invalid', status: 410);
        }

        return response()->view('auth.confirm', [
            'token' => $token,
            'createsAccount' => $magicLinks->wouldCreateAccount($link),
            'needsAgeConfirmation' => $magicLinks->needsAgeConfirmation($link),
        ]);
    }

    public function consume(Request $request, string $token, MagicLinkService $magicLinks, LoginSession $login): RedirectResponse|Response
    {
        try {
            $user = $magicLinks->consume($token, $request->boolean('age_confirmed'));
        } catch (ValidationException $e) {
            // The page sends no referrer, so name the way back explicitly.
            throw $e->redirectTo(route('magic-link.show', $token));
        }

        if ($user === null) {
            return response()->view('auth.link-invalid', status: 410);
        }

        $login->complete($request, $user, LoginSession::METHOD_MAGIC_LINK);

        if ($login->shouldOfferPasskey($user, LoginSession::METHOD_MAGIC_LINK)) {
            return redirect()->route('account.passkey-prompt');
        }

        return redirect($login->targetFor($request));
    }
}
