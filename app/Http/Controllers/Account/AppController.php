<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AppTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Signs out a native app from the browser, e.g. on a lost phone. Listed on the passkeys page. */
class AppController extends Controller
{
    public function destroy(Request $request, string $appToken, AppTokenService $tokens): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($tokens->revoke($user, (int) $appToken), 404);

        return redirect()->route('account.passkeys')->with('status', 'app-signed-out');
    }
}
