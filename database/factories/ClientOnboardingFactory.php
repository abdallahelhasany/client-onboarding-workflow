<?php

namespace Database\Factories;

use App\Models\ClientOnboarding;
use App\Models\OnboardingTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientOnboardingFactory extends Factory
{
    protected $model = ClientOnboarding::class;

    public function definition(): array
    {
        return [
            'onboarding_template_id' => OnboardingTemplate::factory(),
            'client_name' => fake()->company(),
            'client_email' => fake()->unique()->companyEmail(),
            'start_date' => now()->toDateString(),
            'status' => ClientOnboarding::STATUS_ACTIVE,
            'started_by' => User::factory(),
        ];
    }
}
