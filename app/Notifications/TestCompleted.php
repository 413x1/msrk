<?php

namespace App\Notifications;

use App\Models\TestAttempt;
use Illuminate\Notifications\Notification;

class TestCompleted extends Notification
{
    public function __construct(public TestAttempt $attempt) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => 'Test "'.$this->attempt->testSet->title.'" selesai. Nilai: '.rtrim(rtrim(number_format((float) $this->attempt->score, 2, ',', '.'), '0'), ',').'.',
            'url' => route('attempts.result', $this->attempt, false),
        ];
    }
}
