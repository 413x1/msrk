<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ContentReviewed extends Notification
{
    public function __construct(public string $label, public bool $approved, public ?string $note) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->label.($this->approved ? ' disetujui.' : ' ditolak.'.($this->note ? ' Catatan: '.$this->note : '')),
            'url' => null,
        ];
    }
}
