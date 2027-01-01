<?php

namespace App\Http\Resources;

use App\Models\Member;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Task */
class TaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'notes' => $this->notes,
            'due_on' => $this->due_on?->toDateString(),
            // Days until it comes back after ticking off; null: does not repeat.
            'repeat_days' => $this->repeat_days,
            'repeated_from_id' => $this->repeated_from_id,
            // Empty: for everyone.
            'assignee_ids' => $this->assignees->map(fn (Member $member) => $member->id)->values(),
            'pinned_at' => $this->pinned_at?->toIso8601String(),
            'subtasks' => SubtaskResource::collection($this->subtasks),
            'images' => TaskImageResource::collection($this->images),
            'created_by_id' => $this->created_by_id,
            'completed_at' => $this->completed_at?->toIso8601String(),
            'completed_by_id' => $this->completed_by_id,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
