<?php

namespace App\Http\Resources;

use App\Models\TaskImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaskImage */
class TaskImageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'task_id' => $this->task_id,
            // Needs the same authentication as the rest of the API.
            'url' => route('api.task-images.show', ['task' => $this->task_id, 'image' => $this->id]),
            'width' => $this->width,
            'height' => $this->height,
            'size' => $this->size,
            'created_by_id' => $this->created_by_id,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
