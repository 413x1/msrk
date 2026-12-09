<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\User;

/** BR-20: question bank belongs to each teacher; admin may use any. */
class QuestionPolicy
{
    public function update(User $user, Question $question): bool
    {
        return $user->isAdmin() || ($user->isTeacher() && $question->owner_id === $user->id);
    }

    public function delete(User $user, Question $question): bool
    {
        return $this->update($user, $question);
    }

    public function use(User $user, Question $question): bool
    {
        return $this->update($user, $question);
    }
}
