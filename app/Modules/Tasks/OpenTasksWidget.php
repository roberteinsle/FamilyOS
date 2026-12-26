<?php

namespace App\Modules\Tasks;

use App\Models\Member;
use App\Modules\Contracts\HomeWidget;

/** Home page card: how much is open and overdue, and the next open tasks to tick off. */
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
            'overdueCount' => (clone $open)->where('due_on', '<', today()->toDateString())->count(),
            'tasks' => (clone $open)->with('assignees')
                ->orderByRaw('pinned_at is null')->orderBy('pinned_at')
                ->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('created_at')
                ->limit(self::LIMIT)->get(),
        ];
    }
}
