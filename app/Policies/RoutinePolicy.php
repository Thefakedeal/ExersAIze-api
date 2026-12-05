<?php

namespace App\Policies;

use App\Models\Routine;
use App\Models\User;

class RoutinePolicy
{
    /**
     * Determine whether the user can view the routine.
     */
    public function view(User $user, Routine $routine): bool
    {
        if ($routine->isSystem()) {
            return true;
        }

        return $user->id === $routine->user_id;
    }

    /**
     * Determine whether the user can update the routine.
     */
    public function update(User $user, Routine $routine): bool
    {
        if ($routine->isSystem()) {
            return $user->can('routines.update');
        }

        return $user->id === $routine->user_id;
    }

    /**
     * Determine whether the user can delete the routine.
     */
    public function delete(User $user, Routine $routine): bool
    {
        if ($routine->isSystem()) {
            return $user->can('routines.delete');
        }

        return $user->id === $routine->user_id;
    }
}
