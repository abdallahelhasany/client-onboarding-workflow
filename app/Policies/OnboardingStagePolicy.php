<?php

namespace App\Policies;

use App\Models\OnboardingStage;
use App\Models\User;

class OnboardingStagePolicy
{
    /** Checklist work belongs to the stage owner; admins can step in. */
    public function update(User $user, OnboardingStage $stage): bool
    {
        return $user->isAdmin() || $stage->owner_id === $user->id;
    }
}
