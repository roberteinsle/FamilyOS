<?php

namespace App\Support;

use App\Models\Member;
use App\Models\Task;

/**
 * "for you and Max" / "for everyone": who a task is meant for, as plain text.
 * Expects $task->assignees loaded.
 */
final class AssigneeLabel
{
    public static function for(Task $task, Member $me): string
    {
        $forMe = $task->assignees->contains(fn (Member $member) => $member->is($me));
        $others = $task->assignees->reject(fn (Member $member) => $member->is($me))->pluck('name')->implode(', ');

        return match (true) {
            $task->assignees->isEmpty() => __('for everyone'),
            $forMe && $others === '' => __('for you'),
            $forMe => __('for you and :names', ['names' => $others]),
            default => __('for :names', ['names' => $others]),
        };
    }
}
