<?php

namespace Database\Factories;

use App\Models\OnboardingTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

class OnboardingTemplateFactory extends Factory
{
    protected $model = OnboardingTemplate::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true).' onboarding',
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
