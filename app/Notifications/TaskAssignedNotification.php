<?php

namespace App\Notifications;

use App\Models\Member;
use App\Models\Task;
use App\Models\User;
use App\Notifications\Channels\HasWebPush;
use App\Notifications\Channels\WebPushChannel;
use App\Services\Push\PushMessage;
use Illuminate\Notifications\Notification;

/** Tells a member that someone assigned them a task. */
class TaskAssignedNotification extends Notification implements HasWebPush
{
    public function __construct(public Task $task, public Member $assignedBy) {}

    /**
     * @return list<class-string>
     */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(User $notifiable): PushMessage
    {
        $locale = $notifiable->locale ?: (string) config('app.locale');

        return new PushMessage(
            title: __(':name assigned you a task', ['name' => $this->assignedBy->name], $locale),
            body: $this->task->title,
            url: '/tasks',
            tag: 'task-assigned-'.$this->task->id,
        );
    }
}
