<?php

namespace App\Http\Resources;

use App\Models\FamilyMailSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The family's mail account without its password: has_password only.
 *
 * @mixin FamilyMailSettings
 */
class FamilyMailSettingsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'host' => $this->host,
            'port' => $this->port,
            'encryption' => $this->encryption,
            'username' => $this->username,
            'has_password' => filled($this->password),
            'from_address' => $this->from_address,
            'from_name' => $this->from_name,
            'enabled' => $this->enabled,
            'daily_limit' => $this->daily_limit,
            'sent_today' => $this->sent_on?->isToday() ? $this->sent_today : 0,
            'last_verified_at' => $this->last_verified_at?->toIso8601String(),
            'last_failure_at' => $this->last_failure_at?->toIso8601String(),
        ];
    }
}
