<?php

namespace App\Policies;

use App\Models\ClientOnboarding;
use App\Models\User;

class ClientOnboardingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ClientOnboarding $onboarding): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
    }

    public function recordPayment(User $user, ClientOnboarding $onboarding): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
    }

    public function uploadDocument(User $user, ClientOnboarding $onboarding): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
    }
}
