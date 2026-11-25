<?php

namespace App\Policies;

use App\Enums\ContentStatus;
use App\Models\Content;
use App\Models\User;

class ContentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Second line of defence behind ClientVisibleScope. */
    public function view(User $user, Content $content): bool
    {
        if ($user->isAccountManager()) {
            return true;
        }

        return $user->customer_id === $content->customer_id
            && $content->status !== ContentStatus::Draft;
    }

    public function create(User $user): bool
    {
        return $user->isAccountManager();
    }

    public function update(User $user, Content $content): bool
    {
        return $user->isAccountManager();
    }

    public function delete(User $user, Content $content): bool
    {
        return $user->isAccountManager();
    }

    public function useAi(User $user): bool
    {
        return $user->isAccountManager();
    }
}
