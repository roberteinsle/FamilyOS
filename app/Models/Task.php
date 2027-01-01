<?php

namespace App\Models;

use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A task of a family. family_id, created_by_id, pinned_at and the completion
 * fields are internal and only set by TaskService (forceFill). No assignees
 * means "for everyone".
 *
 * @property string $id
 * @property string $family_id
 * @property string $title
 * @property string|null $notes
 * @property string|null $created_by_id
 * @property Carbon|null $due_on
 * @property Carbon|null $pinned_at
 * @property Carbon|null $completed_at
 * @property string|null $completed_by_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Family $family
 * @property-read Collection<int, Member> $assignees
 * @property-read Collection<int, Subtask> $subtasks
 * @property-read Collection<int, TaskImage> $images
 * @property-read Member|null $creator
 * @property-read Member|null $completer
 */
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = ['title', 'notes', 'due_on'];

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'completed_at' => 'datetime',
            'pinned_at' => 'datetime',
        ];
    }

    /** Whether the member has to do it: assigned to them or to nobody, which means everyone. Expects assignees loaded. */
    public function isFor(Member $member): bool
    {
        return $this->assignees->isEmpty() || $this->assignees->contains($member);
    }

    public function isDone(): bool
    {
        return $this->completed_at !== null;
    }

    /** Still open and the due date is over (same rule as OpenTasksWidget's count). */
    public function isOverdue(): bool
    {
        return ! $this->isDone() && $this->due_on !== null && $this->due_on->lt(today());
    }

    /**
     * @return BelongsTo<Family, $this>
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function isPinned(): bool
    {
        return $this->pinned_at !== null;
    }

    /**
     * @return BelongsToMany<Member, $this>
     */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'task_assignees')->withTimestamps()->withTrashed()->orderBy('name');
    }

    /**
     * @return HasMany<TaskImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(TaskImage::class)->orderBy('created_at');
    }

    /**
     * @return HasMany<Subtask, $this>
     */
    public function subtasks(): HasMany
    {
        return $this->hasMany(Subtask::class)->orderBy('position')->orderBy('created_at');
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'created_by_id')->withTrashed();
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'completed_by_id')->withTrashed();
    }
}
