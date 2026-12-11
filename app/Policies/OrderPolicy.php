<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $order->customer_id === $user->id;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $order->customer_id === $user->id
            && $order->status === 'pending_payment';
    }

    public function viewForBusiness(User $user, Order $order): bool
    {
        return $order->business_id === $user->currentBusiness()?->id;
    }

    public function verifyPayment(User $user, Order $order): bool
    {
        return $order->business_id === $user->currentBusiness()?->id;
    }

    public function updateStatus(User $user, Order $order): bool
    {
        return $order->business_id === $user->currentBusiness()?->id;
    }
}
