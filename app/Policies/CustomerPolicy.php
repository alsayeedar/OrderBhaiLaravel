<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Staff);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->viewAny($user) && $customer->tenant_id === $user->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Staff);
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->view($user, $customer);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager)
            && $customer->tenant_id === $user->tenant_id;
    }
}
