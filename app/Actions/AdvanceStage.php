<?php

namespace App\Actions;

use App\Models\OnboardingStage;
use App\Models\StageEvent;
use App\Models\User;
use App\Support\AutoAdvanceEvaluator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdvanceStage
{
    public function __construct(private AutoAdvanceEvaluator $evaluator) {}

    /**
     * Complete a stage once its checklist is finished, record who advanced it,
     * then cascade any automatic stages that are now unblocked.
     *
     * @throws ValidationException when the stage is blocked or its checklist is incomplete
     */
    public function handle(OnboardingStage $stage, User $actor): OnboardingStage
    {
        return DB::transaction(function () use ($stage, $actor) {
            $stage->refresh();

            if ($stage->isDone()) {
                return $stage;
            }

            if ($stage->isBlocked()) {
                throw ValidationException::withMessages([
                    'stage' => 'This stage cannot start until the previous stages are done.',
                ]);
            }

            if (! $stage->checklistComplete()) {
                throw ValidationException::withMessages([
                    'stage' => 'Complete every checklist item before advancing this stage.',
                ]);
            }

            $stage->forceFill([
                'status' => OnboardingStage::STATUS_DONE,
                'started_at' => $stage->started_at ?? now(),
                'completed_at' => now(),
            ])->save();

            $stage->events()->create([
                'actor_id' => $actor->id,
                'kind' => StageEvent::KIND_ADVANCED,
                'note' => 'Checklist completed.',
            ]);

            $onboarding = $stage->onboarding;

            $this->evaluator->evaluate($onboarding, $actor);

            return $stage;
        });
    }
}
