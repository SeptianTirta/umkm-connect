<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->currentBusiness() !== null;
    }

    public function create(User $user): bool
    {
        return $user->currentBusiness() !== null;
    }

    public function view(User $user, Product $product): bool
    {
        return $product->business_id === $user->currentBusiness()?->id;
    }

    public function update(User $user, Product $product): bool
    {
        return $product->business_id === $user->currentBusiness()?->id;
    }

    public function delete(User $user, Product $product): bool
    {
        return $product->business_id === $user->currentBusiness()?->id;
    }
}
