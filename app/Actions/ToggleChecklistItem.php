<?php

namespace App\Actions;

use App\Models\OnboardingStage;
use App\Models\StageEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ToggleChecklistItem
{
    public function __construct(private AdvanceStage $advanceStage) {}

    /**
     * Flip one checklist item. Checking the last open item starts the stage if
     * needed and advances it; unchecking reopens an item but never revives a
     * completed stage.
     *
     * @throws ValidationException when the stage is done, blocked, or the index is invalid
     */
    public function handle(OnboardingStage $stage, int $index, bool $done, User $actor): OnboardingStage
    {
        return DB::transaction(function () use ($stage, $index, $done, $actor) {
            $stage->refresh();

            if ($stage->isDone()) {
                throw ValidationException::withMessages([
                    'checklist' => 'This stage is already done.',
                ]);
            }

            if ($stage->isBlocked()) {
                throw ValidationException::withMessages([
                    'checklist' => 'This stage cannot start until the previous stages are done.',
                ]);
            }

            $checklist = $stage->checklist ?? [];

            if (! array_key_exists($index, $checklist)) {
                throw ValidationException::withMessages([
                    'checklist' => 'Unknown checklist item.',
                ]);
            }

            $checklist[$index]['done'] = $done;
            $checklist[$index]['done_at'] = $done ? now()->toISOString() : null;
            $checklist[$index]['done_by'] = $done ? $actor->id : null;

            $attributes = ['checklist' => $checklist];

            if ($done && $stage->status === OnboardingStage::STATUS_PENDING) {
                $attributes['status'] = OnboardingStage::STATUS_IN_PROGRESS;
                $attributes['started_at'] = now();
            }

            $stage->forceFill($attributes)->save();

            $stage->events()->create([
                'actor_id' => $actor->id,
                'kind' => StageEvent::KIND_CHECKLIST_TOGGLED,
                'note' => ($done ? 'Checked' : 'Unchecked').': '.$checklist[$index]['label'],
            ]);

            if ($done && $stage->checklistComplete()) {
                $this->advanceStage->handle($stage, $actor);
            }

            return $stage->refresh();
        });
    }
}
