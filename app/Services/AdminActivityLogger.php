<?php

namespace App\Services;

use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AdminActivityLogger
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function log(User $admin, string $action, ?Model $subject = null, array $data = []): AdminActivityLog
    {
        return AdminActivityLog::create([
            'admin_id' => $admin->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'data' => $data,
        ]);
    }
}
