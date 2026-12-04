<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Novel;
use App\Models\User;

class NovelPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Novel $novel): bool
    {
        return $this->isOwnedBy($user, $novel);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Novel $novel): bool
    {
        return $this->isOwnedBy($user, $novel);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Novel $novel): bool
    {
        return $this->isOwnedBy($user, $novel);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Novel $novel): bool
    {
        return $this->isOwnedBy($user, $novel);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Novel $novel): bool
    {
        return $this->isOwnedBy($user, $novel);
    }

    private function isOwnedBy(User $user, Novel $novel): bool
    {
        $franchise = $novel->franchise;

        return $franchise !== null
            ? $franchise->user_id === $user->id
            : $novel->user_id === $user->id;
    }
}
