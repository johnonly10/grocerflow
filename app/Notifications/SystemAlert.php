<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** A short message with a link, shown under the bell. */
class SystemAlert extends Notification
{
    public function __construct(private string $message, private string $url) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{message: string, url: string} */
    public function toArray(object $notifiable): array
    {
        return ['message' => $this->message, 'url' => $this->url];
    }
}
