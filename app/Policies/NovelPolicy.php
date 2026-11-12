<?php

namespace App\Policies;

use App\Models\Novel;
use App\Models\User;

class NovelPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Novel $novel): bool
    {
        // Accessible if franchise belongs to user, or franchise is null and user is authenticated
        return $novel->franchise === null || $novel->franchise->user_id === $user->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Novel $novel): bool
    {
        return $novel->franchise === null || $novel->franchise->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Novel $novel): bool
    {
        return $novel->franchise === null || $novel->franchise->user_id === $user->id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Novel $novel): bool
    {
        return $novel->franchise === null || $novel->franchise->user_id === $user->id;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Novel $novel): bool
    {
        return $novel->franchise === null || $novel->franchise->user_id === $user->id;
    }
}
