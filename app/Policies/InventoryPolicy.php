<?php

namespace App\Policies;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;

class InventoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->currentBusiness() !== null;
    }

    public function view(User $user, Inventory $inventory): bool
    {
        $business = $user->currentBusiness();

        return $business !== null
            && $inventory->business_id === $business->id
            && Product::query()
                ->where('business_id', $business->id)
                ->whereKey($inventory->product_id)
                ->where('item_type', 'physical')
                ->exists();
    }

    public function adjust(User $user, Inventory $inventory): bool
    {
        $business = $user->currentBusiness();

        return $business !== null
            && $business->business_type === 'product'
            && $this->view($user, $inventory);
    }
}
