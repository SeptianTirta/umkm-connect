<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

class BusinessPolicy
{
    public function viewDashboard(User $user, Business $business): bool
    {
        return $business->id === $user->currentBusiness()?->id
            && $business->verification_status === 'approved';
    }
}
