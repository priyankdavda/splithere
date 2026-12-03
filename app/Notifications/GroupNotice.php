<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class GroupNotice extends Notification
{
    /**
     * @param  string  $url  Path inside the app to open when the notification is clicked.
     */
    public function __construct(
        public string $title,
        public string $body,
        public string $url,
        public string $icon = '🔔',
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'icon' => $this->icon,
        ];
    }
}
