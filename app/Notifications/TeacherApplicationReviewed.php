<?php

namespace App\Notifications;

use App\Enums\ApplicationStatus;
use App\Models\TeacherApplication;
use Illuminate\Notifications\Notification;

class TeacherApplicationReviewed extends Notification
{
    public function __construct(public TeacherApplication $application) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $approved = $this->application->status === ApplicationStatus::Disetujui;

        return [
            'message' => $approved
                ? 'Pengajuan guru Anda disetujui. Menu guru sudah tersedia.'
                : 'Pengajuan guru Anda ditolak.'.($this->application->note ? ' Catatan: '.$this->application->note : ''),
            'url' => $approved ? route('teacher.courses.index', [], false) : null,
        ];
    }
}
