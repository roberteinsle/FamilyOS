<?php

namespace App\Notifications\Channels;

use App\Models\User;

/**
 * A family notification that can also go out by email through the family's
 * own SMTP account (FamilyMailChannel). Members choose per type.
 */
interface HasFamilyMail
{
    /** Key of the notification type, as listed by a module's notificationTypes(). */
    public function notificationType(): string;

    /** @return array{subject: string, body: string, path: string} path inside the app, e.g. /tasks */
    public function toFamilyMail(User $notifiable): array;
}
