<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Support\AdminArea;
use App\Support\SafeRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Finishes sign-ins. auth.password_confirmed_at (Laravel's password.confirm)
 * guards adding or removing passkeys: a magic link only sets it while the
 * account has no passkey yet, otherwise mail access alone could add one.
 */
class LoginSession
{
    public const METHOD_MAGIC_LINK = 'magic_link';

    public const METHOD_PASSKEY = 'passkey';

    public function complete(Request $request, User $user, string $method): void
    {
        if (! Auth::check() || Auth::id() !== $user->id) {
            Auth::login($user, remember: true);
        }

        $request->session()->regenerate();
        $this->afterSignIn($request, $user, $method);
    }

    /** For sign-ins done elsewhere (the passkey package logs in by itself). */
    public function afterSignIn(Request $request, User $user, string $method): void
    {
        if ($method === self::METHOD_PASSKEY || ! $user->passkeys()->exists()) {
            $request->session()->passwordConfirmed();
        }

        // The admin area (RequirePasskey) only opens for sessions proven with a passkey.
        $request->session()->put(AdminArea::PASSKEY_VERIFIED, $method === self::METHOD_PASSKEY);

        $user->forceFill(['last_login_at' => now()])->save();
    }

    public function shouldOfferPasskey(User $user, string $method): bool
    {
        return $method !== self::METHOD_PASSKEY
            && ! $user->passkeys()->exists()
            && ($user->passkey_prompt_dismissed_at === null || $user->passkey_prompt_dismissed_at->lt(now()->subDays(30)));
    }

    /** Where to go after sign-in. $consume = false only peeks (e.g. on the passkey prompt). */
    public function targetFor(Request $request, bool $consume = true): string
    {
        $intended = $consume ? $request->session()->pull('url.intended') : $request->session()->get('url.intended');

        return SafeRedirect::fromIntendedUrl($intended) ?? route('home', absolute: false);
    }
}
