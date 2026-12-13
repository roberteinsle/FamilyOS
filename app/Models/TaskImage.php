<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A photo attached to a task. All fields are internal and only set by
 * TaskImageService (forceFill); the file sits on the private disk "task-images".
 *
 * @property string $id
 * @property string $task_id
 * @property string|null $created_by_id
 * @property string $path
 * @property int $size
 * @property int $width
 * @property int $height
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Task $task
 */
class TaskImage extends Model
{
    use HasUuids;

    /** @var list<string> */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
