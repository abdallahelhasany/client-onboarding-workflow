<?php

namespace App\Policies;

use App\Models\OnboardingTemplate;
use App\Models\User;

class OnboardingTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, OnboardingTemplate $template): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }
}
