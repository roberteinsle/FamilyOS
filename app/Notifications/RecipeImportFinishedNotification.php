<?php

namespace App\Notifications;

use App\Models\RecipeImport;
use App\Models\User;
use App\Notifications\Channels\HasFamilyMail;
use App\Notifications\Channels\HasWebPush;
use App\Services\Notifications\NotificationPreferenceService;
use App\Services\Push\PushMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Traits\Localizable;

/** Tells the member who shared a link that the recipe was read, or that it did not work. */
class RecipeImportFinishedNotification extends Notification implements HasFamilyMail, HasWebPush
{
    use Localizable;

    /** @param  string  $requestLocale  language of the request, for accounts without their own */
    public function __construct(public RecipeImport $import, private readonly string $requestLocale) {}

    /**
     * @return list<class-string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User ? app(NotificationPreferenceService::class)->channels($notifiable, $this) : [];
    }

    public function notificationType(): string
    {
        return 'recipe_import';
    }

    public function toFamilyMail(User $notifiable): array
    {
        [$title, $body] = $this->texts($notifiable);

        return ['subject' => $title, 'body' => $body, 'path' => $this->path()];
    }

    public function toWebPush(User $notifiable): PushMessage
    {
        [$title, $body] = $this->texts($notifiable);

        return new PushMessage(title: $title, body: $body, url: $this->path(), tag: 'recipe-import-'.$this->import->id);
    }

    /** @return array{string, string} */
    private function texts(User $notifiable): array
    {
        return $this->withLocale($notifiable->locale ?: $this->requestLocale, fn () => $this->import->status === RecipeImport::READY
            ? [__('Your recipe is ready to check'), (string) ($this->import->draft['title'] ?? '')]
            : [__('The recipe could not be read'), (string) $this->import->errorMessage()]);
    }

    private function path(): string
    {
        return '/recipes/import/'.$this->import->id;
    }
}
