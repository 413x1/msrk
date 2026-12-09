<?php

namespace App\Notifications;

use App\Models\Discussion;
use Illuminate\Notifications\Notification;

class DiscussionAnswered extends Notification
{
    public function __construct(public Discussion $reply, public ?string $url) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->reply->user->name.' membalas pertanyaan Anda.',
            'url' => $this->url,
        ];
    }
}
