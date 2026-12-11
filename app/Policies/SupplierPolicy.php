<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->currentBusiness() !== null;
    }

    public function create(User $user): bool
    {
        return $user->currentBusiness() !== null;
    }

    public function view(User $user, Supplier $supplier): bool
    {
        return $supplier->business_id === $user->currentBusiness()?->id;
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $supplier->business_id === $user->currentBusiness()?->id;
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $supplier->business_id === $user->currentBusiness()?->id;
    }
}
