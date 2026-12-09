<?php

namespace App\Policies;

use App\Models\TestSet;
use App\Models\User;

class TestSetPolicy
{
    public function update(User $user, TestSet $testSet): bool
    {
        return $user->isAdmin() || ($user->isTeacher() && $testSet->owner_id === $user->id);
    }

    public function delete(User $user, TestSet $testSet): bool
    {
        return $this->update($user, $testSet);
    }
}
