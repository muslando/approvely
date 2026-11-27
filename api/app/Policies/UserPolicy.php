<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /** The team directory is an agency-side screen. */
    public function viewAny(User $user): bool
    {
        return $user->isAccountManager();
    }

    public function create(User $user): bool
    {
        return $user->isAccountManager();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isAccountManager();
    }
}
