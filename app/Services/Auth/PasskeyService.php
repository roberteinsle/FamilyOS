<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Laravel\Passkeys\Passkey;

/** Read side of a user's passkeys; registering and signing in go through laravel/passkeys. */
class PasskeyService
{
    /** @return Collection<int, Passkey> newest first, only the given user's passkeys */
    public function forUser(User $user): Collection
    {
        return $user->passkeys()->latest('created_at')->latest('id')->get(['id', 'name', 'created_at', 'last_used_at']);
    }
}
