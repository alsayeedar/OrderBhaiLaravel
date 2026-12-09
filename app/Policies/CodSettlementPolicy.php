<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\CodSettlement;
use App\Models\User;

class CodSettlementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager);
    }

    public function recordPayment(User $user, CodSettlement $settlement): bool
    {
        return $this->viewAny($user) && $settlement->tenant_id === $user->tenant_id;
    }
}
