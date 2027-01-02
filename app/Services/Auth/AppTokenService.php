<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;

/**
 * Sign-in of native apps: a magic link requested by an app is exchanged for a
 * Sanctum token. The app proves with a secret (code_verifier) that it is the
 * one that asked for the link, so a link caught by another app is worthless.
 */
class AppTokenService
{
    public const ABILITY = 'app';

    public function __construct(private readonly MagicLinkService $magicLinks) {}

    /**
     * @return array{token: string, user: User}|null null when the link cannot be used by this app
     *
     * @throws ValidationException when a new account lacks the age confirmation; the link stays usable
     */
    public function exchange(string $linkToken, string $verifier, string $deviceName, bool $ageConfirmed): ?array
    {
        $challenge = $this->magicLinks->findUsable($linkToken)?->app_challenge;

        if ($challenge === null || ! hash_equals($challenge, hash('sha256', $verifier))) {
            return null;
        }

        $user = $this->magicLinks->consume($linkToken, $ageConfirmed);

        return $user === null ? null : [
            'token' => $this->issue($user, $deviceName),
            'user' => $user,
        ];
    }

    /** A new sign-in of an app; callers have proven who the user is. */
    public function issue(User $user, string $deviceName): string
    {
        return $user->createToken($deviceName, [self::ABILITY], $this->expiry())->plainTextToken;
    }

    /** The token of the app making this request; null for a browser session. */
    public function current(User $user): ?PersonalAccessToken
    {
        /** @var PersonalAccessToken|TransientToken|null $token */
        $token = $user->currentAccessToken();

        return $token instanceof PersonalAccessToken ? $token : null;
    }

    /** @return Collection<int, PersonalAccessToken> signed-in apps of this user, last used first */
    public function forUser(User $user): Collection
    {
        return $user->tokens()
            ->where('expires_at', '>', now())
            ->orderByRaw('coalesce(last_used_at, created_at) desc')
            ->orderByDesc('id')
            ->get(['id', 'name', 'created_at', 'last_used_at', 'expires_at']);
    }

    /** Signs one of the user's own apps out; false when it is not theirs or already gone. */
    public function revoke(User $user, int $id): bool
    {
        return $user->tokens()->whereKey($id)->delete() === 1;
    }

    /** Sliding expiry: an app in use stays signed in. Written at most once a day per token. */
    public function extend(PersonalAccessToken $token): void
    {
        $expiry = $this->expiry();

        if ($token->expires_at !== null && $token->expires_at->lt($expiry->copy()->subDay())) {
            $token->forceFill(['expires_at' => $expiry])->save();
        }
    }

    public function purgeExpired(): int
    {
        return PersonalAccessToken::query()->where('expires_at', '<=', now())->delete();
    }

    private function expiry(): Carbon
    {
        return now()->addDays((int) config('familyos.apps.token_ttl_days'));
    }
}
