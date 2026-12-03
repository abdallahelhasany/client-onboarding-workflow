<?php

namespace App\Support;

use App\Models\ClientOnboarding;
use App\Models\OnboardingStage;
use App\Models\StageEvent;
use App\Models\TemplateStage;
use App\Models\User;

class AutoAdvanceEvaluator
{
    /**
     * Advance every stage whose automatic condition is currently met and whose
     * predecessors are done. Repeats until no further stage can move, so a
     * chain of auto stages collapses in one pass.
     *
     * @return OnboardingStage[] the stages advanced in this pass, in order
     */
    public function evaluate(ClientOnboarding $onboarding, ?User $actor = null): array
    {
        $advanced = [];

        while (true) {
            $onboarding->unsetRelation('stages');

            $stage = $onboarding->stages()
                ->where('status', '!=', OnboardingStage::STATUS_DONE)
                ->whereNotNull('auto_condition')
                ->orderBy('position')
                ->get()
                ->first(fn (OnboardingStage $candidate) => ! $candidate->isBlocked()
                    && $this->conditionMet($onboarding, $candidate->auto_condition));

            if (! $stage) {
                break;
            }

            $stage->forceFill([
                'status' => OnboardingStage::STATUS_DONE,
                'started_at' => $stage->started_at ?? now(),
                'completed_at' => now(),
            ])->save();

            $stage->events()->create([
                'actor_id' => $actor?->id,
                'kind' => StageEvent::KIND_AUTO_ADVANCED,
                'note' => $this->conditionNote($stage->auto_condition),
            ]);

            $advanced[] = $stage;
        }

        $onboarding->unsetRelation('stages');
        $remaining = $onboarding->stages()->where('status', '!=', OnboardingStage::STATUS_DONE)->count();

        if ($remaining === 0 && $onboarding->status !== ClientOnboarding::STATUS_COMPLETED) {
            $onboarding->forceFill([
                'status' => ClientOnboarding::STATUS_COMPLETED,
                'completed_at' => now(),
            ])->save();
        }

        return $advanced;
    }

    public function conditionMet(ClientOnboarding $onboarding, string $condition): bool
    {
        return match ($condition) {
            TemplateStage::CONDITION_PAYMENT_RECORDED => $onboarding->payments()->exists(),
            TemplateStage::CONDITION_DOCUMENT_UPLOADED => $onboarding->documents()->exists(),
            default => false,
        };
    }

    private function conditionNote(string $condition): string
    {
        return match ($condition) {
            TemplateStage::CONDITION_PAYMENT_RECORDED => 'Advanced automatically: a payment was recorded.',
            TemplateStage::CONDITION_DOCUMENT_UPLOADED => 'Advanced automatically: a document was uploaded.',
            default => 'Advanced automatically.',
        };
    }
}
