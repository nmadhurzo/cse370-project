<?php

namespace App\Policies;

use App\Models\CartItem;
use App\Models\User;

class CartItemPolicy
{
    /**
     * Only the owner of the cart may change the quantity of an item in it.
     */
    public function update(User $user, CartItem $cartItem): bool
    {
        return $cartItem->cart->user_id === $user->id;
    }

    /**
     * Only the owner of the cart may remove an item from it.
     */
    public function delete(User $user, CartItem $cartItem): bool
    {
        return $cartItem->cart->user_id === $user->id;
    }
}
