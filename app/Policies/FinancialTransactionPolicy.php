<?php

namespace App\Policies;

use App\Models\FinancialTransaction;
use App\Models\User;

class FinancialTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->currentBusiness() !== null;
    }

    public function create(User $user): bool
    {
        return $user->currentBusiness() !== null;
    }
}
