<?php

namespace App\Notifications\Channels;

use App\Mail\FamilyNotificationMail;
use App\Models\User;
use App\Services\Mail\FamilyMailService;
use Illuminate\Notifications\Notification;

/**
 * Sends a family notification by email through the family's own SMTP
 * account. Never throws (FamilyMailService::deliver).
 */
class FamilyMailChannel
{
    public function __construct(private FamilyMailService $mail) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! $notification instanceof HasFamilyMail) {
            return;
        }
        $family = $notifiable->member()->with('family')->first()?->family;
        $settings = $family ? $this->mail->activeFor($family) : null;
        if ($settings === null) {
            return;
        }

        $locale = $notifiable->locale ?: (string) config('app.locale');
        $content = $notification->toFamilyMail($notifiable);

        $this->mail->deliver($settings, $notifiable->email, new FamilyNotificationMail(
            subjectLine: $content['subject'],
            body: $content['body'],
            url: url($content['path']),
            fromAddress: $settings->from_address,
            fromName: $settings->from_name,
            mailLocale: $locale,
        ));
    }
}
