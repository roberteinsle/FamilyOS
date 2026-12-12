<?php

namespace App\Modules\Tasks;

use App\Models\Member;
use App\Modules\Contracts\HomeWidget;

/** Home page card: the next open tasks of the family. */
class OpenTasksWidget implements HomeWidget
{
    /** Tasks listed on the card. */
    public const LIMIT = 5;

    public function view(): string
    {
        return 'modules.tasks.widget';
    }

    public function data(Member $me): array
    {
        $open = $me->family->tasks()->whereNull('completed_at');

        return [
            'me' => $me,
            'openCount' => (clone $open)->count(),
            'tasks' => (clone $open)->with('assignees')
                ->orderByRaw('pinned_at is null')->orderBy('pinned_at')
                ->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('created_at')
                ->limit(self::LIMIT)->get(),
        ];
    }
}
