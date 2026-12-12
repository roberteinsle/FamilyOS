<?php

namespace App\Modules\Tasks;

use App\Modules\Contracts\Module;

/**
 * The first module: family tasks. The task logic stays in
 * App\Services\Tasks\TaskService; this class only describes the module for
 * the registry.
 */
class TasksModule implements Module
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
        return __('Create tasks, assign them to anyone in the family, children included, and tick them off. Whoever created a task gets a push notification when it is done.');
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
}
