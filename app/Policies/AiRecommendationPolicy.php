<?php

namespace App\Policies;

use App\Models\AiRecommendation;
use App\Models\User;

class AiRecommendationPolicy
{
    public function view(User $user, AiRecommendation $recommendation): bool
    {
        return $recommendation->business_id === $user->currentBusiness()?->id;
    }

    public function dismiss(User $user, AiRecommendation $recommendation): bool
    {
        return $recommendation->business_id === $user->currentBusiness()?->id;
    }
}
