<?php

namespace App\Http\Resources;

use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Member */
class MemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'role' => $this->role,
            'has_account' => $this->user_id !== null,
            'is_me' => $this->user_id !== null && $this->user_id === $request->user()?->id,
            'avatar_url' => $this->avatar_id === null ? null : route('api.members.avatar.show', ['member' => $this->id, 'v' => $this->avatar_id]),
            'updated_at' => $this->updated_at->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
