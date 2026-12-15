<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Notifications;

use Illuminate\Notifications\Notification;

/** Notification interne (cloche de l'en-tête) : canal base de données uniquement. */
class InternalNotification extends Notification
{
    public function __construct(private readonly string $title, private readonly string $body, private readonly ?string $url = null, private readonly string $kind = 'info') {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'kind' => $this->kind];
    }
}
