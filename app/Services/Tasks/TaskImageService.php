<?php

namespace App\Services\Tasks;

use App\Models\Family;
use App\Models\Task;
use App\Models\TaskImage;
use App\Models\User;
use App\Support\ImageSanitizer;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Photos of a task. Adding and deleting follow the rights for changing the
 * task (creator or parents); every family member sees them. Files are stored
 * without metadata on the private disk "task-images" under
 * {family}/{task}/{image}.webp and removed together with their row, their
 * task or their family. Adding with the same client UUID is idempotent.
 */
class TaskImageService
{
    public function __construct(private TaskService $tasks, private ImageSanitizer $sanitizer) {}

    public function add(User $actor, Task $task, UploadedFile $file, ?string $id = null): TaskImage
    {
        $me = $this->tasks->mayChange($actor, $task);

        if ($id !== null && $id !== '') {
            $existing = TaskImage::query()->whereKey($id)->first();
            if ($existing !== null) {
                if ($existing->task_id === $task->id) {
                    return $existing; // Replayed upload from an offline queue.
                }

                throw ValidationException::withMessages(['id' => __('This ID is already taken.')]);
            }
        }

        $max = (int) config('familyos.task_images.max_per_task');
        if ($task->images()->count() >= $max) {
            throw ValidationException::withMessages(['image' => __('A task can have at most :count photos.', ['count' => $max])]);
        }

        $clean = $this->sanitizer->sanitize($file->getRealPath() ?: '', (int) config('familyos.task_images.max_side'));

        $image = new TaskImage;
        $image->forceFill(array_filter(['id' => $id ?: null]) + [
            'task_id' => $task->id,
            'created_by_id' => $me->id,
            'path' => '',
            'size' => strlen($clean['data']),
            'width' => $clean['width'],
            'height' => $clean['height'],
        ]);
        $image->id ??= $image->newUniqueId();
        $image->path = "{$task->family_id}/{$task->id}/{$image->id}.webp";

        $this->disk()->put($image->path, $clean['data']);

        try {
            DB::transaction(function () use ($image, $task) {
                $image->save();
                $task->touch(); // Offline clients sync by updated_at.
            });
        } catch (Throwable $e) {
            $this->disk()->delete($image->path);
            throw $e;
        }

        return $image;
    }

    public function delete(User $actor, Task $task, TaskImage $image): void
    {
        $this->tasks->mayChange($actor, $task);
        $this->belongsTo($task, $image);

        $image->delete();
        $this->disk()->delete($image->path);
        $task->touch();
    }

    /**
     * Absolute path of the file, after checking the actor's family (404 otherwise).
     */
    public function file(User $actor, Task $task, TaskImage $image): string
    {
        $this->tasks->sameFamily($actor, $task);
        $this->belongsTo($task, $image);

        if (! $this->disk()->exists($image->path)) {
            abort(404);
        }

        return $this->disk()->path($image->path);
    }

    /**
     * Removes all photos of a task (rows and files), e.g. when the task is deleted.
     */
    public function deleteAllOf(Task $task): void
    {
        $task->images()->delete();
        $this->disk()->deleteDirectory("{$task->family_id}/{$task->id}");
    }

    /**
     * Gives the next task of a repeating one its own copies of the photos (TaskService).
     * A file that cannot be copied is left out; it must not stop anyone from ticking off.
     */
    public function copyAll(Task $from, Task $to): void
    {
        foreach ($from->images as $image) {
            $copy = $image->replicate();
            $copy->id = $copy->newUniqueId();
            $copy->task_id = $to->id;
            $copy->path = "{$to->family_id}/{$to->id}/{$copy->id}.webp";

            if (! rescue(fn () => $this->disk()->copy($image->path, $copy->path), false)) {
                continue;
            }

            $copy->save();
        }
    }

    /**
     * Removes every photo file of a family, used when the family is purged (rows go with the DB cascade).
     */
    public function deleteAllOfFamily(Family $family): void
    {
        $this->disk()->deleteDirectory($family->id);
    }

    private function belongsTo(Task $task, TaskImage $image): void
    {
        if ($image->task_id !== $task->id) {
            abort(404);
        }
    }

    private function disk(): Filesystem
    {
        return Storage::disk('task-images');
    }
}
