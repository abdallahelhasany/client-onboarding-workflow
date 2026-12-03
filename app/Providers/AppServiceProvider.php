<?php

namespace App\Providers;

use App\Models\ClientOnboarding;
use App\Models\OnboardingStage;
use App\Models\OnboardingTemplate;
use App\Policies\ClientOnboardingPolicy;
use App\Policies\OnboardingStagePolicy;
use App\Policies\OnboardingTemplatePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Gate::policy(OnboardingTemplate::class, OnboardingTemplatePolicy::class);
        Gate::policy(ClientOnboarding::class, ClientOnboardingPolicy::class);
        Gate::policy(OnboardingStage::class, OnboardingStagePolicy::class);
    }
}
