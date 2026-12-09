<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, User $member): bool
    {
        return $user->isOwner()
            && $member->tenant_id === $user->tenant_id
            && $member->id !== $user->id
            && ! $member->isOwner();
    }

    public function delete(User $user, User $member): bool
    {
        return $user->isOwner()
            && $member->tenant_id === $user->tenant_id
            && $member->id !== $user->id
            && ! $member->isOwner();
    }
}
