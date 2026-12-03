<?php

namespace Database\Factories;

use App\Models\OnboardingTemplate;
use App\Models\TemplateStage;
use Illuminate\Database\Eloquent\Factories\Factory;

class TemplateStageFactory extends Factory
{
    protected $model = TemplateStage::class;

    public function definition(): array
    {
        return [
            'onboarding_template_id' => OnboardingTemplate::factory(),
            'name' => fake()->words(2, true),
            'position' => 1,
            'offset_days' => 0,
            'default_owner_id' => null,
            'auto_condition' => null,
            'checklist' => ['First item', 'Second item'],
        ];
    }
}
