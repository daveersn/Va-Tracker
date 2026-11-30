<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    public function create(User $user): bool
    {
        return $user->is_admin;
    }

    public function update(User $user, User $account): bool
    {
        return $user->is_admin;
    }

    public function manageAdminAccess(User $user, User $account): bool
    {
        return $user->is_admin && ! $user->is($account);
    }
}
