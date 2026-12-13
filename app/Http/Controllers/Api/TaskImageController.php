<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaskImageRequest;
use App\Http\Resources\TaskImageResource;
use App\Models\Task;
use App\Models\TaskImage;
use App\Models\User;
use App\Services\Tasks\TaskImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Photos of a task: upload (multipart), download for family members, delete. */
class TaskImageController extends Controller
{
    public function __construct(private TaskImageService $images) {}

    public function store(TaskImageRequest $request, Task $task): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('image');
        $image = $this->images->add($user, $task, $file, $request->validated('id'));

        return (new TaskImageResource($image))->response()->setStatusCode($image->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Request $request, Task $task, TaskImage $image): BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();

        return self::download($this->images->file($user, $task, $image));
    }

    public function destroy(Request $request, Task $task, TaskImage $image): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->images->delete($user, $task, $image);

        return response()->noContent();
    }

    /** Private photos: never stored by shared caches, always shown as an image. */
    public static function download(string $path): BinaryFileResponse
    {
        $response = response()->file($path, [
            'Content-Type' => 'image/webp',
            'Content-Disposition' => 'inline',
        ]);
        // BinaryFileResponse is public by default.
        $response->setPrivate();
        $response->setMaxAge(86400);

        return $response;
    }
}
