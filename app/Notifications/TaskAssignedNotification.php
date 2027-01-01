<?php

namespace App\Notifications;

use App\Models\Member;
use App\Models\Task;
use App\Models\User;
use App\Notifications\Channels\HasFamilyMail;
use App\Notifications\Channels\HasWebPush;
use App\Services\Notifications\NotificationPreferenceService;
use App\Services\Push\PushMessage;
use Illuminate\Notifications\Notification;

/** Tells a member that someone assigned them a task. */
class TaskAssignedNotification extends Notification implements HasFamilyMail, HasWebPush
{
    public function __construct(public Task $task, public Member $assignedBy) {}

    /**
     * @return list<class-string>
     */
    public function via(object $notifiable): array
    {
        // Push, family email, both or nothing: the member's choice for this type.
        return $notifiable instanceof User ? app(NotificationPreferenceService::class)->channels($notifiable, $this) : [];
    }

    public function notificationType(): string
    {
        return 'task_assigned';
    }

    public function toFamilyMail(User $notifiable): array
    {
        $locale = $notifiable->locale ?: (string) config('app.locale');

        return [
            'subject' => __(':name assigned you a task', ['name' => $this->assignedBy->name], $locale),
            'body' => $this->task->title,
            'path' => '/tasks',
        ];
    }

    public function toWebPush(User $notifiable): PushMessage
    {
        $locale = $notifiable->locale ?: (string) config('app.locale');

        return new PushMessage(
            title: __(':name assigned you a task', ['name' => $this->assignedBy->name], $locale),
            body: $this->task->title,
            url: '/tasks',
            tag: 'task-assigned-'.$this->task->id,
            appPath: '/tasks/'.$this->task->id,
        );
    }
}
