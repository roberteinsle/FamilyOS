<?php

namespace App\Modules\Tasks;

use App\Http\Resources\TaskResource;
use App\Models\Family;
use App\Modules\Contracts\HasFamilyData;
use App\Modules\Contracts\HasNotificationTypes;
use App\Modules\Contracts\Module;
use App\Services\Tasks\TaskImageService;
use App\Services\Tasks\TaskService;

/**
 * The first module: family tasks. The task logic stays in
 * App\Services\Tasks\TaskService; this class only describes the module for
 * the registry.
 */
class TasksModule implements HasFamilyData, HasNotificationTypes, Module
{
    public function key(): string
    {
        return 'tasks';
    }

    public function label(): string
    {
        return __('Tasks');
    }

    public function description(): string
    {
        return __('Create tasks with a due date, a note, photos and subtasks, assign them to one or more people in the family, children included, pin the important ones and tick them off. Assigned members and the creator get push notifications.');
    }

    public function icon(): string
    {
        return 'modules.tasks.icon';
    }

    public function routeName(): string
    {
        return 'tasks.index';
    }

    public function apiPrefix(): string
    {
        return 'tasks';
    }

    public function filamentResources(): array
    {
        return [];
    }

    public function homeWidgets(): array
    {
        return [new OpenTasksWidget];
    }

    public function exportFamilyData(Family $family): array
    {
        return ['tasks' => TaskResource::collection(app(TaskService::class)->forExport($family))->resolve()];
    }

    public function purgeFamilyData(Family $family): void
    {
        // Task rows cascade with the family row; photo files live on a disk.
        app(TaskImageService::class)->deleteAllOfFamily($family);
    }

    public function notificationTypes(): array
    {
        return [
            'task_completed' => __('Someone ticked off a task you created'),
            'task_assigned' => __('Someone assigned you a task'),
        ];
    }
}
