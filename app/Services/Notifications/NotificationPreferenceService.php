<?php

namespace App\Services\Notifications;

use App\Models\NotificationPreference;
use App\Models\User;
use App\Modules\Contracts\HasNotificationTypes;
use App\Modules\ModuleRegistry;
use App\Notifications\Channels\AppPushChannel;
use App\Notifications\Channels\FamilyMailChannel;
use App\Notifications\Channels\HasFamilyMail;
use App\Notifications\Channels\WebPushChannel;
use App\Services\Mail\FamilyMailService;
use Illuminate\Validation\ValidationException;

/**
 * Per account and notification type: push, email (family SMTP), both or
 * none. Types come from the active modules (HasNotificationTypes).
 */
class NotificationPreferenceService
{
    public function __construct(
        private readonly ModuleRegistry $modules,
        private readonly FamilyMailService $familyMail,
    ) {}

    /** @return array<string, string> type => translated description */
    public function types(): array
    {
        $types = [];
        foreach ($this->modules->active() as $module) {
            if ($module instanceof HasNotificationTypes) {
                $types += $module->notificationTypes();
            }
        }

        return $types;
    }

    /** @return array<string, string> type => channel for every known type */
    public function for(User $user): array
    {
        $stored = NotificationPreference::query()->where('user_id', $user->id)->pluck('channel', 'type')->all();
        $result = [];
        foreach (array_keys($this->types()) as $type) {
            $result[$type] = $stored[$type] ?? NotificationPreference::DEFAULT_CHANNEL;
        }

        return $result;
    }

    /**
     * @param  array<string, string>  $preferences  type => channel
     * @return array<string, string>
     */
    public function update(User $user, array $preferences): array
    {
        $types = $this->types();
        foreach ($preferences as $type => $channel) {
            if (! isset($types[$type]) || ! in_array($channel, NotificationPreference::CHANNELS, true)) {
                throw ValidationException::withMessages(['preferences' => __('Unknown notification type or channel.')]);
            }
        }
        foreach ($preferences as $type => $channel) {
            $preference = NotificationPreference::query()->firstOrNew(['user_id' => $user->id, 'type' => $type]);
            $preference->forceFill(['user_id' => $user->id, 'type' => $type, 'channel' => $channel])->save();
        }

        return $this->for($user);
    }

    /**
     * Channels for one notification to one account. Email only when the
     * family has an active mail account; otherwise "mail" falls back to push,
     * so nobody silently gets nothing.
     *
     * @return list<class-string>
     */
    public function channels(User $user, HasFamilyMail $notification): array
    {
        $channel = $this->for($user)[$notification->notificationType()] ?? NotificationPreference::DEFAULT_CHANNEL;
        $family = $user->member()->with('family')->first()?->family;
        $mailReady = $family !== null && $this->familyMail->activeFor($family) !== null;

        $push = [WebPushChannel::class, AppPushChannel::class];

        return match ($channel) {
            'none' => [],
            'both' => $mailReady ? [...$push, FamilyMailChannel::class] : $push,
            'mail' => $mailReady ? [FamilyMailChannel::class] : $push,
            default => $push,
        };
    }
}
