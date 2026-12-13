<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse as Contract;
use Illuminate\Http\RedirectResponse;

/** Signing out in the admin area ends on the public landing page, like in the app. */
class AdminLogoutResponse implements Contract
{
    public function toResponse($request): RedirectResponse
    {
        return redirect()->route('home');
    }
}
