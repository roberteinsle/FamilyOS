<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AppTokenService;
use App\Services\Auth\PasskeyService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The user's passkeys and signed-in apps, reachable from the profile menu; adding one uses laravel/passkeys. */
class PasskeyController extends Controller
{
    public function index(Request $request, PasskeyService $passkeys, AppTokenService $apps): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('account.passkeys', [
            'passkeys' => $passkeys->forUser($user),
            'apps' => $apps->forUser($user),
        ]);
    }
}
