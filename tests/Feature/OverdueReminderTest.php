<?php

namespace Tests\Feature;

use App\Models\ClientOnboarding;
use App\Models\OnboardingStage;
use App\Models\OnboardingTemplate;
use App\Models\StageEvent;
use App\Models\User;
use App\Notifications\OverdueStageReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OverdueReminderTest extends TestCase
{
    use RefreshDatabase;

    private function overdueOnboarding(User $owner): ClientOnboarding
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $template = OnboardingTemplate::factory()->create();
        $template->stages()->create([
            'name' => 'Contract', 'position' => 1, 'offset_days' => 3,
            'default_owner_id' => $owner->id, 'auto_condition' => null,
            'checklist' => ['Draft sent'],
        ]);

        return app(\App\Actions\StartOnboarding::class)->handle(
            $template, 'Late Client', 'late@example.com', Carbon::today()->subDays(10), $admin
        );
    }

    public function test_overdue_detection_flags_past_due_open_stages(): void
    {
        $owner = User::factory()->create();
        $onboarding = $this->overdueOnboarding($owner);

        $stage = $onboarding->stages()->first();
        $this->assertTrue($stage->isOverdue());
        $this->assertCount(1, $onboarding->overdueStages());

        // Done stages are never overdue.
        $stage->forceFill(['status' => OnboardingStage::STATUS_DONE, 'completed_at' => now()])->save();
        $this->assertFalse($stage->isOverdue());
        $this->assertCount(0, $onboarding->refresh()->overdueStages());

        // A future due date is not overdue.
        $stage->forceFill(['status' => OnboardingStage::STATUS_PENDING, 'due_date' => Carbon::today()->addDays(2)])->save();
        $this->assertFalse($stage->refresh()->isOverdue());
    }

    public function test_reminder_command_notifies_each_owner_once_with_their_stages(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $this->overdueOnboarding($owner);

        $this->artisan('onboarding:remind-overdue')->assertSuccessful();

        Notification::assertSentTo(
            $owner,
            OverdueStageReminder::class,
            fn ($notification) => count($notification->stages) === 1
                && $notification->stages[0]->name === 'Contract'
        );

        $this->assertDatabaseHas('stage_events', [
            'kind' => StageEvent::KIND_REMINDER_SENT,
            'actor_id' => null,
        ]);
    }

    public function test_reminder_command_skips_on_time_and_done_stages(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $onboarding = $this->overdueOnboarding($owner);
        $onboarding->stages()->first()->forceFill(['due_date' => Carbon::today()->addDays(3)])->save();

        $this->artisan('onboarding:remind-overdue')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_board_shows_overdue_badge(): void
    {
        $owner = User::factory()->create();
        $onboarding = $this->overdueOnboarding($owner);
        $admin = User::where('role', User::ROLE_ADMIN)->first();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Late Client')
            ->assertSee('overdue', false);
    }
}
