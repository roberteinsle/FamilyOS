<?php

namespace App\Services\Ai;

use App\Models\FamilyAiSettings;
use App\Models\User;
use App\Services\Family\FamilyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * Every family brings its own AI key; there is no key of the instance. Only
 * parents set, test and delete it. It is stored encrypted and never returned,
 * rendered, logged or exported.
 */
class FamilyAiService
{
    public function __construct(private readonly FamilyService $families, private readonly AiProvider $provider) {}

    public function settingsFor(User $actor): ?FamilyAiSettings
    {
        return $this->find($this->families->parentOf($actor)->family_id);
    }

    public function availableFor(string $familyId): bool
    {
        return FamilyAiSettings::query()->where('family_id', $familyId)->exists();
    }

    /** Stores the key only after the provider accepted it. */
    public function save(User $actor, #[SensitiveParameter] string $apiKey): FamilyAiSettings
    {
        $familyId = $this->families->parentOf($actor)->family_id;
        $this->verify($apiKey);

        $settings = $this->find($familyId) ?? new FamilyAiSettings;
        $settings->api_key = $apiKey;
        $settings->forceFill([
            'family_id' => $familyId,
            'provider' => $this->provider->key(),
            'last4' => substr($apiKey, -4),
            'last_verified_at' => now(),
        ])->save();

        return $settings;
    }

    public function test(User $actor): FamilyAiSettings
    {
        $settings = $this->settingsFor($actor);
        if ($settings === null) {
            throw ValidationException::withMessages(['api_key' => __('Save the AI key first.')]);
        }

        $this->verify($settings->api_key);
        $settings->forceFill(['last_verified_at' => now()])->save();

        return $settings;
    }

    public function delete(User $actor): void
    {
        FamilyAiSettings::query()->where('family_id', $this->families->parentOf($actor)->family_id)->delete();
    }

    /**
     * One request with the family's key, counted against its daily limit.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     *
     * @throws AiException
     */
    public function extract(string $familyId, string $instructions, ?string $text, ?string $image, array $schema): array
    {
        $settings = $this->find($familyId) ?? throw new AiException('needs_key');
        if (! $this->takeFromDailyLimit($settings)) {
            throw new AiException('daily_limit');
        }

        return $this->provider->extract($settings->api_key, $instructions, $text, $image, $schema);
    }

    private function find(string $familyId): ?FamilyAiSettings
    {
        return FamilyAiSettings::query()->where('family_id', $familyId)->first();
    }

    private function verify(#[SensitiveParameter] string $apiKey): void
    {
        try {
            $this->provider->verify($apiKey);
        } catch (AiException $e) {
            throw ValidationException::withMessages(['api_key' => match ($e->reason) {
                'invalid_key' => __('The provider does not accept this key. Copy it again completely.'),
                'quota' => __('The AI account has no credit left or reached its limit.'),
                default => __('The provider cannot be reached right now. Try again in a few minutes.'),
            }]);
        }
    }

    /** Atomically counts one request; false when today's limit is used up. */
    private function takeFromDailyLimit(FamilyAiSettings $settings): bool
    {
        $today = now()->toDateString();

        return DB::transaction(function () use ($settings, $today) {
            FamilyAiSettings::query()->whereKey($settings->id)
                ->where(fn ($q) => $q->whereNull('used_on')->orWhere('used_on', '!=', $today))
                ->update(['used_on' => $today, 'used_today' => 0]);

            return FamilyAiSettings::query()->whereKey($settings->id)
                ->where('used_today', '<', (int) config('familyos.ai.daily_requests'))
                ->increment('used_today') === 1;
        });
    }
}
