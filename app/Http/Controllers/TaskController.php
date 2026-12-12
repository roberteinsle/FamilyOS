<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use App\Services\Tasks\SubtaskService;
use App\Services\Tasks\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Task page and plain form fallback for the task list. With JavaScript, the page talks to
 * the JSON API instead (and queues changes while offline).
 */
class TaskController extends Controller
{
    /** Days a done task stays visible on the task page. */
    public const DONE_VISIBLE_DAYS = 7;

    public function __construct(private TaskService $tasks, private SubtaskService $subtasks) {}

    public function index(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->member()->with('family')->first();

        if ($member === null) {
            return redirect()->route('family.create');
        }

        $tasks = $member->family->tasks()->with(['assignees', 'creator', 'completer', 'subtasks']);

        return view('tasks.index', [
            'me' => $member,
            'family' => $member->family,
            'members' => $member->family->members()->orderBy('name')->get(),
            'openTasks' => (clone $tasks)->whereNull('completed_at')
                ->orderByRaw('pinned_at is null')->orderBy('pinned_at')
                ->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('created_at')->get(),
            'doneTasks' => (clone $tasks)->where('completed_at', '>=', now()->subDays(self::DONE_VISIBLE_DAYS))
                ->latest('completed_at')->get(),
        ]);
    }

    public function store(TaskRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->tasks->create($user, $request->taskData());

        return redirect()->route('tasks.index');
    }

    public function complete(Request $request, Task $task): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->tasks->complete($user, $task);

        return redirect()->route('tasks.index');
    }

    public function reopen(Request $request, Task $task): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->tasks->reopen($user, $task);

        return redirect()->route('tasks.index');
    }

    public function pin(Request $request, Task $task): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->tasks->pin($user, $task, $request->isMethod('put'));

        return redirect()->route('tasks.index');
    }

    public function completeSubtask(Request $request, Task $task, Subtask $subtask): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->subtasks->complete($user, $task, $subtask);

        return redirect()->route('tasks.index');
    }

    public function reopenSubtask(Request $request, Task $task, Subtask $subtask): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->subtasks->reopen($user, $task, $subtask);

        return redirect()->route('tasks.index');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->tasks->delete($user, $task);

        return redirect()->route('tasks.index');
    }
}
