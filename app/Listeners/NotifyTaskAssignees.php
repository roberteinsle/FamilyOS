<?php

namespace App\Listeners;

use App\Events\TaskAssigned;
use App\Models\Member;
use App\Notifications\TaskAssignedNotification;

/**
 * Pushes "X assigned you a task" to the accounts of newly assigned members.
 * Members without an account (small children) get nothing. Runs after the
 * response (defer), so a slow push service never delays saving the task.
 */
class NotifyTaskAssignees
{
    public function handle(TaskAssigned $event): void
    {
        $users = $event->members->load('user')
            ->map(fn (Member $member) => $member->user)
            ->filter()
            ->values();

        if ($users->isEmpty()) {
            return;
        }

        $notification = new TaskAssignedNotification($event->task, $event->assignedBy);
        defer(function () use ($users, $notification) {
            foreach ($users as $user) {
                $user->notify($notification);
            }
        });
    }
}
