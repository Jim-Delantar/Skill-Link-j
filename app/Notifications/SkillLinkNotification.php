<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

// One simple notification type used everywhere in SkillLink.
// It is saved in the "notifications" table and shown under the bell icon.
//
// Example:
//   $user->notify(new SkillLinkNotification('Session cancelled', 'Python basics was cancelled.', route('groups.index'), 'x'));
class SkillLinkNotification extends Notification
{
    public function __construct(
        public string $title,
        public string $message,
        public string $url,
        public string $icon = 'inbox',
    ) {
    }

    // "database" = store it in the notifications table (no email needed).
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    // Keep only the page path ("/groups/1"), not the full address, so links still
    // work if the site runs on another address or port (localhost, 127.0.0.1:8010...).
    public static function pathOnly(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $query = parse_url($url, PHP_URL_QUERY);

        return $query ? "{$path}?{$query}" : $path;
    }

    // What gets saved in the "data" column.
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => self::pathOnly($this->url),
            'icon' => $this->icon,
        ];
    }
}
