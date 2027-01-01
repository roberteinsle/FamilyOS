<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Services\Push\ApnsSender;
use App\Services\Push\AppPushDeviceService;
use Illuminate\Notifications\Notification;

/** Sends the same message as WebPushChannel to the iPhone apps of an account. */
class AppPushChannel
{
    public function __construct(private AppPushDeviceService $devices, private ApnsSender $sender) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! $notification instanceof HasWebPush || ! ApnsSender::configured()) {
            return;
        }

        $devices = $this->devices->forUser($notifiable);
        if ($devices->isNotEmpty()) {
            $this->sender->send($devices, $notification->toWebPush($notifiable));
        }
    }
}
