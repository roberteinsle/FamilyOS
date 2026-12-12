<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\AdminArea;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin area needs a passkey: an account without one is sent to set it
 * up, a session that was not proven with a passkey (e.g. a magic-link
 * sign-in) is sent to confirm with it. Runs after Filament's Authenticate,
 * so only admins ever get here.
 */
class RequirePasskey
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User $user */
        $user = $request->user();
        $session = $request->session();

        if ($session->get(AdminArea::PASSKEY_VERIFIED) === true && $user->passkeys()->exists()) {
            return $next($request);
        }

        $session->put('url.intended', $request->fullUrl());
        $session->flash('passkey_required', true);

        return $user->passkeys()->exists()
            ? redirect()->route('password.confirm')
            : redirect()->route('account.passkey-prompt');
    }
}
