<?php

namespace App\Services\Ai;

use App\Models\FamilyAiSettings;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Whether content a person shares from an app may go to the AI provider of
 * their family. Every person answers for themselves, and the answer counts
 * for the provider that was named: another provider means asking again.
 */
class AiConsentService
{
    public function __construct(private readonly AiProviders $providers) {}

    /** @return array{provider: string, provider_name: string, consent: bool|null}|null null when the family uses no AI */
    public function statusFor(User $user): ?array
    {
        $familyId = $user->member?->family_id;
        $key = $familyId === null ? null : FamilyAiSettings::query()->where('family_id', $familyId)->value('provider');
        $provider = is_string($key) ? $this->providers->find($key) : null;

        return $provider === null ? null : [
            'provider' => $provider->key(),
            'provider_name' => $provider->name(),
            'consent' => $user->ai_consent_provider === $provider->key() ? $user->ai_consent : null,
        ];
    }

    public function answer(User $user, string $provider, bool $allowed): void
    {
        if (($this->statusFor($user)['provider'] ?? null) !== $provider) {
            throw ValidationException::withMessages(['provider' => __('Your family uses a different AI provider now. Please look at the question again.')]);
        }

        $user->forceFill(['ai_consent' => $allowed, 'ai_consent_provider' => $provider, 'ai_consent_at' => now()])->save();
    }

    /**
     * Whether an app's import may use the AI. Apps that can ask get the
     * question back while it is open; older ones are not stopped by it.
     *
     * @throws AiConsentRequired
     */
    public function allowsImport(User $user, bool $canAsk): bool
    {
        $status = $this->statusFor($user);

        if ($status !== null && $status['consent'] === null && $canAsk) {
            throw new AiConsentRequired($status['provider'], $status['provider_name']);
        }

        return $status === null || $status['consent'] !== false;
    }
}
