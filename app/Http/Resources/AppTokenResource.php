<?php

namespace App\Http\Resources;

use App\Models\User;
use App\Services\Auth\AppTokenService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * A signed-in app; never the token or its hash.
 *
 * @mixin PersonalAccessToken
 */
class AppTokenResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'current' => app(AppTokenService::class)->current($user)?->is($this->resource) ?? false,
            'created_at' => $this->created_at?->toIso8601String(),
            'last_used_at' => $this->last_used_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
        ];
    }
}
