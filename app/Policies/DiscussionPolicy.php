<?php

namespace App\Policies;

use App\Models\Discussion;
use App\Models\User;

class DiscussionPolicy
{
    public function moderate(User $user, Discussion $discussion): bool
    {
        $course = $discussion->course();

        return $user->isAdmin() || ($user->isTeacher() && $course !== null && $course->hasTeacher($user));
    }
}
