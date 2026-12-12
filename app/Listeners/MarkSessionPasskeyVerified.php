<?php

namespace App\Listeners;

use App\Support\AdminArea;
use Illuminate\Support\Facades\Auth;
use Laravel\Passkeys\Events\PasskeyRegistered;

/**
 * Creating a passkey needs the authenticator just like using one, so the
 * session counts as proven with a passkey (no second prompt right after).
 */
class MarkSessionPasskeyVerified
{
    public function handle(PasskeyRegistered $event): void
    {
        $request = request();

        if ($request->hasSession() && Auth::id() === $event->user->getAuthIdentifier()) {
            $request->session()->put(AdminArea::PASSKEY_VERIFIED, true);
        }
    }
}
