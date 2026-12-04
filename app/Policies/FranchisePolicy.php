<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Franchise;
use App\Models\User;

class FranchisePolicy
{
    public function viewAny(): bool
    {
        return true;
    }

    public function view(User $user, Franchise $franchise): bool
    {
        return $franchise->user_id === $user->id;
    }

    public function create(): bool
    {
        return true;
    }

    public function update(User $user, Franchise $franchise): bool
    {
        return $franchise->user_id === $user->id;
    }

    public function delete(User $user, Franchise $franchise): bool
    {
        return $franchise->user_id === $user->id;
    }

    public function restore(User $user, Franchise $franchise): bool
    {
        return $franchise->user_id === $user->id;
    }

    public function forceDelete(User $user, Franchise $franchise): bool
    {
        return $franchise->user_id === $user->id;
    }
}
