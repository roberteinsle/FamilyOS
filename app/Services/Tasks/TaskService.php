<?php

namespace App\Services\Tasks;

use App\Events\TaskAssigned;
use App\Events\TaskCompleted;
use App\Models\Family;
use App\Models\Member;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use App\Services\Family\FamilyLimits;
use App\Services\Family\FamilyService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All changes to tasks. Rights: every family member creates tasks and ticks
 * any task off or reopens it; changing or deleting a task is up to its
 * creator and the parents. All writes are idempotent, so an offline client
 * can safely replay its queue.
 *
 * @phpstan-type TaskInput array{title?: string, notes?: string|null, due_on?: string|null, repeat_days?: int|null, assignee_ids?: list<string>|null, pinned?: bool, subtasks?: list<array{id?: string|null, title: string}>, id?: string|null}
 */
class TaskService
{
    /** Subtasks a single task can hold. */
    public const MAX_SUBTASKS = 50;

    public function __construct(private FamilyService $families) {}

    /**
     * All tasks of the user's family (403 without a family).
     *
     * @return Builder<Task>
     */
    public function visibleTo(User $user): Builder
    {
        $member = $this->families->memberOf($user);

        return Task::query()->where('family_id', $member->family_id);
    }

    /**
     * Every current task of a family, oldest first, for the family export.
     * Rights are checked by the caller (FamilyDataService: parents only).
     *
     * @return Collection<int, Task>
     */
    public function forExport(Family $family): Collection
    {
        return Task::query()->where('family_id', $family->id)->with(['assignees', 'subtasks', 'images'])->orderBy('created_at')->get();
    }

    /**
     * Tasks of the user's family, searched, filtered and sorted (task page and API).
     *
     * @return Builder<Task>
     */
    public function list(User $user, TaskFilter $filter): Builder
    {
        return $filter->apply($this->visibleTo($user));
    }

    /**
     * @param  TaskInput  $data
     */
    public function create(User $actor, array $data): Task
    {
        $me = $this->families->memberOf($actor);

        if (! empty($data['id'])) {
            $existing = Task::withTrashed()->whereKey($data['id'])->first();
            if ($existing !== null) {
                // Replayed request from an offline queue: same task, same answer.
                if ($existing->family_id === $me->family_id && $existing->created_by_id === $me->id) {
                    return $existing;
                }

                throw ValidationException::withMessages(['id' => __('This ID is already taken.')]);
            }
        }

        app(FamilyLimits::class)->assertCanAddTask($me->family_id);
        $assignees = $this->assignees($me, $data['assignee_ids'] ?? []);

        $task = new Task([
            'title' => $data['title'] ?? '',
            'notes' => $data['notes'] ?? null,
            'due_on' => $data['due_on'] ?? null,
            'repeat_days' => $data['repeat_days'] ?? null,
        ]);
        $task->forceFill([
            'family_id' => $me->family_id,
            'created_by_id' => $me->id,
            'pinned_at' => ! empty($data['pinned']) ? now() : null,
        ]);

        if (! empty($data['id'])) {
            $task->forceFill(['id' => $data['id']]);
        }

        DB::transaction(function () use ($task, $assignees, $data) {
            $task->save();
            $task->assignees()->sync($assignees->modelKeys());

            foreach (array_slice($data['subtasks'] ?? [], 0, self::MAX_SUBTASKS) as $subtask) {
                $this->addSubtask($task, $subtask);
            }
        });

        $this->announce($task, $me, $assignees);

        return $task;
    }

    /**
     * Changes only the fields sent. assignee_ids replaces the whole list.
     *
     * @param  TaskInput  $data
     */
    public function update(User $actor, Task $task, array $data): Task
    {
        $me = $this->mayChange($actor, $task);

        $task->fill(array_intersect_key($data, array_flip(['title', 'notes', 'due_on', 'repeat_days'])));

        if (array_key_exists('pinned', $data) && $data['pinned'] !== $task->isPinned()) {
            $task->forceFill(['pinned_at' => $data['pinned'] ? now() : null]);
        }

        $added = new Collection;

        DB::transaction(function () use ($task, $data, $me, &$added) {
            if (array_key_exists('assignee_ids', $data)) {
                $assignees = $this->assignees($me, $data['assignee_ids'] ?? []);
                $changes = $task->assignees()->sync($assignees->modelKeys());
                $added = $assignees->only($changes['attached']);

                if ($changes['attached'] !== [] || $changes['detached'] !== []) {
                    // Offline clients sync by updated_at.
                    $task->updated_at = now();
                }
            }

            $task->save();
        });

        $task->unsetRelation('assignees');
        $this->announce($task, $me, $added);

        return $task;
    }

    /**
     * Pins a task to the top of the list or unpins it. Same rights as a change.
     */
    public function pin(User $actor, Task $task, bool $pinned): Task
    {
        return $this->update($actor, $task, ['pinned' => $pinned]);
    }

    public function delete(User $actor, Task $task): void
    {
        $this->mayChange($actor, $task);

        // Soft delete keeps a tombstone for offline clients; photos go for good.
        DB::transaction(function () use ($task) {
            $task->delete();
            app(TaskImageService::class)->deleteAllOf($task);
        });
    }

    /**
     * Ticks a task off. A repeating task leaves the next one behind in the same step.
     */
    public function complete(User $actor, Task $task): Task
    {
        $me = $this->sameFamily($actor, $task);

        $changed = DB::transaction(function () use ($task, $me) {
            // Only the first of two simultaneous clicks completes the task.
            $affected = Task::query()
                ->whereKey($task->id)
                ->whereNull('completed_at')
                ->update(['completed_at' => now(), 'completed_by_id' => $me->id, 'updated_at' => now()]);

            if ($affected !== 1) {
                return false;
            }

            $this->createNext($task->refresh());

            return true;
        });

        $task->refresh();

        if ($changed && $task->created_by_id !== $me->id) {
            TaskCompleted::dispatch($task, $me);
        }

        return $task;
    }

    /**
     * Takes the tick back, and with it the next task of a repeating one, unless
     * somebody has already worked with that one.
     */
    public function reopen(User $actor, Task $task): Task
    {
        $this->sameFamily($actor, $task);

        if ($task->isDone()) {
            DB::transaction(function () use ($task) {
                $task->forceFill(['completed_at' => null, 'completed_by_id' => null])->save();

                $next = Task::query()->where('repeated_from_id', $task->id)->whereNull('completed_at')
                    ->whereColumn('updated_at', 'created_at')->first();

                if ($next !== null) {
                    $next->delete();
                    app(TaskImageService::class)->deleteAllOf($next);
                }
            });
        }

        return $task;
    }

    /**
     * Same rule as changing a task: creator or a parent. Used by SubtaskService too.
     */
    public function mayChange(User $actor, Task $task): Member
    {
        $me = $this->sameFamily($actor, $task);

        if (! $me->isParent() && $task->created_by_id !== $me->id) {
            throw new AuthorizationException(__('Only the creator or a parent can change this task.'));
        }

        return $me;
    }

    /**
     * The actor's member, if the task belongs to their family (404 otherwise).
     */
    public function sameFamily(User $actor, Task $task): Member
    {
        $me = $this->families->memberOf($actor);

        if ($task->family_id !== $me->family_id) {
            // Other families' tasks look like they do not exist.
            abort(404);
        }

        return $me;
    }

    /**
     * Adds a subtask at the end of the list. Idempotent for a replayed client UUID.
     *
     * @param  array{id?: string|null, title: string}  $data
     */
    public function addSubtask(Task $task, array $data): Subtask
    {
        if (! empty($data['id'])) {
            $existing = Subtask::withTrashed()->whereKey($data['id'])->first();
            if ($existing !== null) {
                if ($existing->task_id === $task->id) {
                    return $existing;
                }

                throw ValidationException::withMessages(['id' => __('This ID is already taken.')]);
            }
        }

        if ($task->subtasks()->count() >= self::MAX_SUBTASKS) {
            throw ValidationException::withMessages(['title' => __('A task can have at most :count subtasks.', ['count' => self::MAX_SUBTASKS])]);
        }

        $subtask = new Subtask(['title' => $data['title']]);
        $subtask->forceFill([
            'task_id' => $task->id,
            'position' => (int) $task->subtasks()->withTrashed()->max('position') + 1,
        ]);

        if (! empty($data['id'])) {
            $subtask->forceFill(['id' => $data['id']]);
        }

        $subtask->save();
        $task->touch();

        return $subtask;
    }

    /**
     * The next task of a repeating one: same text, people, photos and steps (all open again)
     * on the next date. It replaces an open task, so the family's limit does not change,
     * and nobody gets a push for it. Called inside the transaction that ticks the task off.
     */
    private function createNext(Task $task): void
    {
        // After a reopen the next task may still be there (see reopen()): never a second one.
        if ($task->repeat_days === null || Task::query()->where('repeated_from_id', $task->id)->exists()) {
            return;
        }

        $next = new Task([
            'title' => $task->title,
            'notes' => $task->notes,
            'due_on' => $task->nextDueOn(today()),
            'repeat_days' => $task->repeat_days,
        ]);
        $next->forceFill([
            'family_id' => $task->family_id,
            'created_by_id' => $task->created_by_id,
            'pinned_at' => $task->pinned_at,
            'repeated_from_id' => $task->id,
        ])->save();

        // Members who left the family do not get new tasks.
        $next->assignees()->sync($task->assignees->reject(fn (Member $member) => $member->trashed())->modelKeys());

        foreach ($task->subtasks as $subtask) {
            $this->addSubtask($next, ['title' => $subtask->title]);
        }

        app(TaskImageService::class)->copyAll($task, $next);

        // Equal times mean "nobody has changed it yet" for reopen().
        Task::query()->whereKey($next->id)->update(['updated_at' => $next->created_at]);
    }

    /**
     * @param  list<string>|null  $memberIds
     * @return Collection<int, Member>
     */
    private function assignees(Member $me, ?array $memberIds): Collection
    {
        $ids = array_values(array_unique(array_filter($memberIds ?? [], fn ($id) => $id !== '')));

        if ($ids === []) {
            return new Collection;
        }

        $members = Member::query()->whereKey($ids)->where('family_id', $me->family_id)->get();

        if ($members->count() !== count($ids)) {
            throw ValidationException::withMessages(['assignee_ids' => __('Choose a member of your family.')]);
        }

        return $members;
    }

    /**
     * Tells newly assigned members about the task (push), except the one who assigned it.
     *
     * @param  Collection<int, Member>  $members
     */
    private function announce(Task $task, Member $by, Collection $members): void
    {
        $others = $members->reject(fn (Member $member) => $member->is($by))->values();

        if ($others->isNotEmpty()) {
            TaskAssigned::dispatch($task, $by, $others);
        }
    }
}
