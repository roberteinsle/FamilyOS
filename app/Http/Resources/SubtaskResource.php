<?php

namespace App\Http\Resources;

use App\Models\Subtask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Subtask */
class SubtaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'task_id' => $this->task_id,
            'title' => $this->title,
            'position' => $this->position,
            'completed_at' => $this->completed_at?->toIso8601String(),
            'completed_by_id' => $this->completed_by_id,
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
