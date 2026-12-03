<?php

namespace Database\Factories;

use App\Models\ClientOnboarding;
use App\Models\OnboardingStage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OnboardingStageFactory extends Factory
{
    protected $model = OnboardingStage::class;

    public function definition(): array
    {
        return [
            'client_onboarding_id' => ClientOnboarding::factory(),
            'name' => fake()->words(2, true),
            'position' => 1,
            'owner_id' => User::factory(),
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => OnboardingStage::STATUS_PENDING,
            'auto_condition' => null,
            'checklist' => [
                ['label' => 'Item one', 'done' => false, 'done_at' => null, 'done_by' => null],
            ],
        ];
    }
}
