<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Models\User;
use App\Services\Tasks\TaskFilter;
use App\Services\Tasks\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TaskController extends Controller
{
    public function __construct(private TaskService $tasks) {}

    /**
     * Tasks of the own family. With ?since=<ISO 8601> only changes since
     * then, including deleted tasks (deleted_at set), for offline sync.
     * Optional: ?q= (search in title, note and subtasks), ?assignee=<member id>|everyone,
     * ?status=open|done|all, ?sort=smart|due|newest|oldest|title (default oldest).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['since' => ['sometimes', 'date'], ...TaskFilter::rules()]);

        /** @var User $user */
        $user = $request->user();
        $filter = TaskFilter::fromArray($data, TaskFilter::SORT_OLDEST);
        $query = $this->tasks->list($user, $filter)->with(['assignees', 'subtasks', 'images']);

        if (isset($data['since'])) {
            $query->withTrashed()->where('updated_at', '>', $data['since']);
        }

        return TaskResource::collection($query->get())
            ->additional(['meta' => ['server_time' => now()->toIso8601String()]]);
    }

    public function store(TaskRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $task = $this->tasks->create($user, $request->taskData());

        return (new TaskResource($task))->response()->setStatusCode($task->wasRecentlyCreated ? 201 : 200);
    }

    public function update(TaskRequest $request, Task $task): TaskResource
    {
        /** @var User $user */
        $user = $request->user();

        return new TaskResource($this->tasks->update($user, $task, $request->taskData()));
    }

    public function destroy(Request $request, Task $task): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->tasks->delete($user, $task);

        return response()->noContent();
    }

    public function complete(Request $request, Task $task): TaskResource
    {
        /** @var User $user */
        $user = $request->user();

        return new TaskResource($this->tasks->complete($user, $task));
    }

    public function reopen(Request $request, Task $task): TaskResource
    {
        /** @var User $user */
        $user = $request->user();

        return new TaskResource($this->tasks->reopen($user, $task));
    }
}
