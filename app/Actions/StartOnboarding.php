<?php

namespace App\Actions;

use App\Models\ClientOnboarding;
use App\Models\OnboardingTemplate;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StartOnboarding
{
    /**
     * Instantiate the template into a live onboarding. Stage due dates are
     * computed from the client start date plus each stage's offset, and every
     * stage gets its own owner, checklist and dependency position.
     *
     * @param  array<int, int>  $owners  template_stage_id => user_id overrides
     */
    public function handle(
        OnboardingTemplate $template,
        string $clientName,
        string $clientEmail,
        Carbon $startDate,
        User $startedBy,
        array $owners = []
    ): ClientOnboarding {
        return DB::transaction(function () use ($template, $clientName, $clientEmail, $startDate, $startedBy, $owners) {
            $onboarding = ClientOnboarding::create([
                'onboarding_template_id' => $template->id,
                'client_name' => $clientName,
                'client_email' => $clientEmail,
                'start_date' => $startDate->toDateString(),
                'status' => ClientOnboarding::STATUS_ACTIVE,
                'started_by' => $startedBy->id,
            ]);

            foreach ($template->stages as $templateStage) {
                $checklist = collect($templateStage->checklist ?? [])
                    ->map(fn (string $label) => [
                        'label' => $label,
                        'done' => false,
                        'done_at' => null,
                        'done_by' => null,
                    ])
                    ->values()
                    ->all();

                $onboarding->stages()->create([
                    'name' => $templateStage->name,
                    'position' => $templateStage->position,
                    'owner_id' => $owners[$templateStage->id] ?? $templateStage->default_owner_id ?? $startedBy->id,
                    'due_date' => $startDate->copy()->addDays($templateStage->offset_days)->toDateString(),
                    'status' => \App\Models\OnboardingStage::STATUS_PENDING,
                    'auto_condition' => $templateStage->auto_condition,
                    'checklist' => $checklist,
                ]);
            }

            return $onboarding;
        });
    }
}
