<?php

namespace App\Policies;

use App\Models\Material;
use App\Models\User;

/** BR-12: a teacher only edits their own materials. */
class MaterialPolicy
{
    public function update(User $user, Material $material): bool
    {
        return $user->isAdmin() || ($user->isTeacher() && $material->author_id === $user->id);
    }

    public function delete(User $user, Material $material): bool
    {
        return $this->update($user, $material);
    }
}
