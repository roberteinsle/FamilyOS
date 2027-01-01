<?php

namespace App\Models;

use Carbon\CarbonInterface;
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
 * A task of a family. family_id, created_by_id, pinned_at, repeated_from_id and the
 * completion fields are internal and only set by TaskService (forceFill). No assignees
 * means "for everyone".
 *
 * @property string $id
 * @property string $family_id
 * @property string $title
 * @property string|null $notes
 * @property string|null $created_by_id
 * @property Carbon|null $due_on
 * @property int|null $repeat_days
 * @property string|null $repeated_from_id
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

    /** Days between two dates offered with one tap; any other number up to MAX_REPEAT_DAYS works too. */
    public const REPEAT_PRESETS = [1, 2, 7, 14, 30];

    public const MAX_REPEAT_DAYS = 365;

    protected $fillable = ['title', 'notes', 'due_on', 'repeat_days'];

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'repeat_days' => 'integer',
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

    /** "every 2 weeks", or null for a task that does not repeat. */
    public function repeatLabel(): ?string
    {
        return $this->repeat_days === null ? null : self::repeatText($this->repeat_days);
    }

    /** Due date with the short weekday in the reader's language: "Fri, Jan 1, 2027". */
    public function dueLabel(): ?string
    {
        return $this->due_on?->locale(app()->getLocale())->isoFormat('ddd, ll');
    }

    public static function repeatText(int $days): string
    {
        if ($days % 7 === 0) {
            return trans_choice('{1} every week|[2,*] every :count weeks', intdiv($days, 7));
        }

        return trans_choice('{1} every day|[2,*] every :count days', $days);
    }

    /**
     * Due date of the next task when this one is ticked off on $today: the next date in
     * its rhythm after today, so a weekly task keeps its weekday even when it was done
     * late. Without a due date the days count from today.
     */
    public function nextDueOn(CarbonInterface $today): CarbonInterface
    {
        $days = max(1, (int) $this->repeat_days);

        if ($this->due_on === null) {
            return $today->copy()->addDays($days);
        }

        $late = max(0, (int) $this->due_on->diffInDays($today));

        return $this->due_on->copy()->addDays((intdiv($late, $days) + 1) * $days);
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
