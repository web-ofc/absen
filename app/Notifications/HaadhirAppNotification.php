<?php

namespace App\Notifications;

use App\Jobs\SendFcmPushJob;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * In-app Notification (tabel `notifications`) + auto-dispatch FCM Push Job untuk Mobile.
 */
class HaadhirAppNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly string $category = 'general',
        public readonly array $meta = []
    ) {
    }

    public function via(object $notifiable): array
    {
        if (isset($notifiable->id)) {
            SendFcmPushJob::dispatch(
                (int) $notifiable->id,
                $this->title,
                $this->body,
                array_merge(['category' => $this->category], $this->meta)
            );
        }

        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'category' => $this->category,
            'meta' => $this->meta,
        ];
    }
}
