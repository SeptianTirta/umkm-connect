<?php

namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\User;

class PurchaseOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->currentBusiness() !== null;
    }

    public function create(User $user): bool
    {
        return $user->currentBusiness() !== null;
    }

    public function view(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $purchaseOrder->business_id === $user->currentBusiness()?->id;
    }

    public function receive(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $purchaseOrder->business_id === $user->currentBusiness()?->id;
    }

    public function cancel(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $purchaseOrder->business_id === $user->currentBusiness()?->id;
    }
}
