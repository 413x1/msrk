<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    /** Teachers of the course can add subjects/materials; admin manages everything. */
    public function teach(User $user, Course $course): bool
    {
        return $user->isAdmin() || ($user->isTeacher() && $course->hasTeacher($user));
    }

    public function update(User $user, Course $course): bool
    {
        return $user->isAdmin();
    }
}
