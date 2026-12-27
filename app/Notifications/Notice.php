<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** A short in-app message with a link. */
class Notice extends Notification
{
    public function __construct(private string $title, private string $body, private string $url) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }
}
