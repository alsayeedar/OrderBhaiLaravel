<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Staff, UserRole::Packer);
    }

    public function view(User $user, Order $order): bool
    {
        return $this->viewAny($user) && $order->tenant_id === $user->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Staff);
    }

    public function update(User $user, Order $order): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Staff)
            && $order->tenant_id === $user->tenant_id
            && $order->status === OrderStatus::Pending;
    }

    public function confirm(User $user, Order $order): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Staff)
            && $order->tenant_id === $user->tenant_id
            && $order->status === OrderStatus::Pending;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Staff)
            && $order->tenant_id === $user->tenant_id
            && $order->booking_token === null
            && in_array($order->status, [OrderStatus::Pending, OrderStatus::Confirmed], true);
    }

    public function markPacked(User $user, Order $order): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Staff, UserRole::Packer)
            && $order->tenant_id === $user->tenant_id
            && $order->status === OrderStatus::Confirmed;
    }

    public function dispatch(User $user, Order $order): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager)
            && $order->tenant_id === $user->tenant_id
            && $order->status === OrderStatus::Confirmed;
    }

    public function markDelivered(User $user, Order $order): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager)
            && $order->tenant_id === $user->tenant_id
            && $order->status === OrderStatus::Shipped;
    }

    public function markReturned(User $user, Order $order): bool
    {
        return $user->hasRole(UserRole::Owner, UserRole::Manager)
            && $order->tenant_id === $user->tenant_id
            && $order->status === OrderStatus::Shipped;
    }
}
