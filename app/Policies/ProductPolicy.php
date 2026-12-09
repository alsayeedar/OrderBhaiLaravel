<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Staff, UserRole::Packer);
    }

    public function view(User $user, Product $product): bool
    {
        return $this->viewAny($user) && $product->tenant_id === $user->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager);
    }

    public function update(User $user, Product $product): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager)
            && $product->tenant_id === $user->tenant_id;
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager)
            && $product->tenant_id === $user->tenant_id;
    }
}
