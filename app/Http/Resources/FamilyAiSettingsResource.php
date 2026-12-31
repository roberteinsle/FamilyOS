<?php

namespace App\Http\Resources;

use App\Models\FamilyAiSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The family's AI access without its key: only the last four characters.
 *
 * @mixin FamilyAiSettings
 */
class FamilyAiSettingsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'has_key' => true,
            'provider' => $this->provider,
            'last4' => $this->last4,
            'model' => config('familyos.ai.models.'.$this->provider),
            'daily_limit' => (int) config('familyos.ai.daily_requests'),
            'used_today' => $this->used_on?->isToday() ? $this->used_today : 0,
            'last_verified_at' => $this->last_verified_at?->toIso8601String(),
        ];
    }
}
