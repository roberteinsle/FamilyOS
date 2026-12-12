<?php

namespace App\Services\Tasks;

use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Changes to the subtasks of a task. Rights follow the task: every family
 * member ticks subtasks off or reopens them; adding, renaming and deleting is
 * up to the task's creator and the parents. Every change touches the task, so
 * offline clients sync the whole task again. All writes are idempotent.
 */
class SubtaskService
{
    public function __construct(private TaskService $tasks) {}

    /**
     * @param  array{id?: string|null, title: string}  $data
     */
    public function create(User $actor, Task $task, array $data): Subtask
    {
        $this->tasks->mayChange($actor, $task);

        return $this->tasks->addSubtask($task, $data);
    }

    /**
     * @param  array{title?: string}  $data
     */
    public function update(User $actor, Task $task, Subtask $subtask, array $data): Subtask
    {
        $this->tasks->mayChange($actor, $task);
        $this->belongsTo($task, $subtask);

        $subtask->fill(array_intersect_key($data, array_flip(['title'])));

        if ($subtask->isDirty()) {
            $subtask->save();
            $task->touch();
        }

        return $subtask;
    }

    public function delete(User $actor, Task $task, Subtask $subtask): void
    {
        $this->tasks->mayChange($actor, $task);
        $this->belongsTo($task, $subtask);

        // Soft delete keeps a tombstone, like tasks.
        $subtask->delete();
        $task->touch();
    }

    public function complete(User $actor, Task $task, Subtask $subtask): Subtask
    {
        $me = $this->tasks->sameFamily($actor, $task);
        $this->belongsTo($task, $subtask);

        // Only the first of two simultaneous clicks counts.
        $affected = DB::table('task_subtasks')
            ->where('id', $subtask->id)
            ->whereNull('completed_at')
            ->update(['completed_at' => now(), 'completed_by_id' => $me->id, 'updated_at' => now()]);

        if ($affected === 1) {
            $task->touch();
        }

        return $subtask->refresh();
    }

    public function reopen(User $actor, Task $task, Subtask $subtask): Subtask
    {
        $this->tasks->sameFamily($actor, $task);
        $this->belongsTo($task, $subtask);

        if ($subtask->isDone()) {
            $subtask->forceFill(['completed_at' => null, 'completed_by_id' => null])->save();
            $task->touch();
        }

        return $subtask;
    }

    private function belongsTo(Task $task, Subtask $subtask): void
    {
        if ($subtask->task_id !== $task->id) {
            abort(404);
        }
    }
}
