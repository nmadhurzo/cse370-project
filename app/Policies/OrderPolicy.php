<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /**
     * Admins may look at any order (and its invoice), but paying for or
     * cancelling an order as the customer stays with the customer.
     */
    public function before(User $user, string $ability): ?bool
    {
        return $ability === 'view' && $user->isAdmin() ? true : null;
    }

    /**
     * Customers may only see their own orders.
     */
    public function view(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }

    /**
     * Customers may pick, retry or complete a payment on their own orders
     * until the order is paid or cancelled.
     */
    public function pay(User $user, Order $order): bool
    {
        return $order->user_id === $user->id && $order->canChangePayment();
    }

    /**
     * Customers may cancel their own orders before packing starts.
     */
    public function cancel(User $user, Order $order): bool
    {
        return $order->user_id === $user->id && $order->canBeCancelledByCustomer();
    }
}
