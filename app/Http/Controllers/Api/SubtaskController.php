<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubtaskRequest;
use App\Http\Resources\SubtaskResource;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use App\Services\Tasks\SubtaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Subtasks of a task. The task itself lists them in TaskResource. */
class SubtaskController extends Controller
{
    public function __construct(private SubtaskService $subtasks) {}

    public function store(SubtaskRequest $request, Task $task): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{id?: string|null, title: string} $data */
        $data = $request->validated();
        $subtask = $this->subtasks->create($user, $task, $data);

        return (new SubtaskResource($subtask))->response()->setStatusCode($subtask->wasRecentlyCreated ? 201 : 200);
    }

    public function update(SubtaskRequest $request, Task $task, Subtask $subtask): SubtaskResource
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{title?: string} $data */
        $data = $request->validated();

        return new SubtaskResource($this->subtasks->update($user, $task, $subtask, $data));
    }

    public function destroy(Request $request, Task $task, Subtask $subtask): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->subtasks->delete($user, $task, $subtask);

        return response()->noContent();
    }

    public function complete(Request $request, Task $task, Subtask $subtask): SubtaskResource
    {
        /** @var User $user */
        $user = $request->user();

        return new SubtaskResource($this->subtasks->complete($user, $task, $subtask));
    }

    public function reopen(Request $request, Task $task, Subtask $subtask): SubtaskResource
    {
        /** @var User $user */
        $user = $request->user();

        return new SubtaskResource($this->subtasks->reopen($user, $task, $subtask));
    }
}
