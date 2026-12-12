<?php

namespace App\Models;

use Database\Factories\SubtaskFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A step inside a task that members tick off one by one. task_id, position and
 * the completion fields are internal and only set by SubtaskService (forceFill).
 *
 * @property string $id
 * @property string $task_id
 * @property string $title
 * @property int $position
 * @property Carbon|null $completed_at
 * @property string|null $completed_by_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Task $task
 */
class Subtask extends Model
{
    /** @use HasFactory<SubtaskFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'task_subtasks';

    protected $fillable = ['title'];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'position' => 'integer',
        ];
    }

    public function isDone(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
