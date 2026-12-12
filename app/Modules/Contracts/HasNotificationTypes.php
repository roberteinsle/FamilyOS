<?php

namespace App\Modules\Contracts;

/**
 * A module that sends notifications to members. Members choose per type
 * whether they get it by push, email (family SMTP), both or not at all.
 */
interface HasNotificationTypes
{
    /** @return array<string, string> type key => translated description, e.g. "A task you created was ticked off" */
    public function notificationTypes(): array;
}
