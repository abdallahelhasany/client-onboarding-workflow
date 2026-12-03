<?php

namespace App\Console\Commands;

use App\Models\OnboardingStage;
use App\Models\StageEvent;
use App\Notifications\OverdueStageReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class RemindOverdueStageOwners extends Command
{
    protected $signature = 'onboarding:remind-overdue {--date= : Override today (YYYY-MM-DD), for testing}';

    protected $description = 'Notify every stage owner about their overdue, unfinished onboarding stages';

    public function handle(): int
    {
        $today = $this->option('date')
            ? Carbon::parse($this->option('date'))->startOfDay()
            : Carbon::today();

        $stages = OnboardingStage::query()
            ->with(['onboarding', 'owner'])
            ->where('status', '!=', OnboardingStage::STATUS_DONE)
            ->whereDate('due_date', '<', $today)
            ->get();

        if ($stages->isEmpty()) {
            $this->info('No overdue stages.');

            return self::SUCCESS;
        }

        $notified = 0;

        foreach ($stages->groupBy('owner_id') as $ownerStages) {
            $owner = $ownerStages->first()->owner;

            if (! $owner) {
                continue;
            }

            Notification::send($owner, new OverdueStageReminder($ownerStages->all()));

            foreach ($ownerStages as $stage) {
                $stage->events()->create([
                    'actor_id' => null,
                    'kind' => StageEvent::KIND_REMINDER_SENT,
                    'note' => 'Overdue reminder sent to '.$owner->email,
                ]);

                Log::info('Overdue onboarding stage reminder', [
                    'stage_id' => $stage->id,
                    'stage' => $stage->name,
                    'owner_id' => $owner->id,
                    'due_date' => $stage->due_date->toDateString(),
                ]);
            }

            $notified++;
        }

        $this->info(sprintf('Reminded %d owner(s) about %d overdue stage(s).', $notified, $stages->count()));

        return self::SUCCESS;
    }
}
