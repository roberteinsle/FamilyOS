<?php

namespace App\Events;

use App\Models\Member;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Members were added to a task (on create or change). Never contains the
 * member who assigned it. The push notification to the assignees hooks in here.
 */
class TaskAssigned
{
    use Dispatchable;

    /**
     * @param  Collection<int, Member>  $members
     */
    public function __construct(public Task $task, public Member $assignedBy, public Collection $members) {}
}
