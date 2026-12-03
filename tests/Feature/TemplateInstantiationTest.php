<?php

namespace Tests\Feature;

use App\Actions\StartOnboarding;
use App\Models\ClientOnboarding;
use App\Models\OnboardingTemplate;
use App\Models\TemplateStage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TemplateInstantiationTest extends TestCase
{
    use RefreshDatabase;

    private function template(User $defaultOwner): OnboardingTemplate
    {
        $template = OnboardingTemplate::factory()->create();

        $template->stages()->create([
            'name' => 'Contract signed', 'position' => 1, 'offset_days' => 3,
            'default_owner_id' => $defaultOwner->id, 'auto_condition' => null,
            'checklist' => ['Draft sent', 'Countersigned'],
        ]);
        $template->stages()->create([
            'name' => 'Deposit paid', 'position' => 2, 'offset_days' => 7,
            'default_owner_id' => null, 'auto_condition' => TemplateStage::CONDITION_PAYMENT_RECORDED,
            'checklist' => ['Invoice issued'],
        ]);
        $template->stages()->create([
            'name' => 'Handover', 'position' => 3, 'offset_days' => 14,
            'default_owner_id' => $defaultOwner->id, 'auto_condition' => null,
            'checklist' => ['Handover delivered'],
        ]);

        return $template;
    }

    public function test_instantiation_computes_dates_and_copies_checklists(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $owner = User::factory()->create();
        $template = $this->template($owner);

        $onboarding = app(StartOnboarding::class)->handle(
            $template, 'Acme Corp', 'ops@acme.example', Carbon::parse('2026-12-01'), $admin
        );

        $this->assertDatabaseCount('onboarding_stages', 3);

        $stages = $onboarding->stages->keyBy('position');

        $this->assertSame('2026-12-04', $stages[1]->due_date->toDateString());
        $this->assertSame('2026-12-08', $stages[2]->due_date->toDateString());
        $this->assertSame('2026-12-15', $stages[3]->due_date->toDateString());

        $this->assertSame($owner->id, $stages[1]->owner_id);
        $this->assertSame($admin->id, $stages[2]->owner_id, 'Stage without a default owner falls back to the starter');

        $this->assertSame(
            ['Draft sent', 'Countersigned'],
            array_column($stages[1]->checklist, 'label')
        );
        $this->assertFalse($stages[1]->checklist[0]['done']);

        $this->assertSame('payment_recorded', $stages[2]->auto_condition);
        $this->assertSame(0, $onboarding->progressPercent());
        $this->assertSame(ClientOnboarding::STATUS_ACTIVE, $onboarding->status);
    }

    public function test_owner_overrides_are_honoured(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $template = $this->template($owner);

        $stage1Id = $template->stages()->where('position', 1)->value('id');

        $onboarding = app(StartOnboarding::class)->handle(
            $template, 'Acme Corp', 'ops@acme.example', now(), $admin, [$stage1Id => $other->id]
        );

        $this->assertSame($other->id, $onboarding->stages()->where('position', 1)->value('owner_id'));
        $this->assertSame($owner->id, $onboarding->stages()->where('position', 3)->value('owner_id'));
    }

    public function test_two_onboardings_from_one_template_stay_independent(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $owner = User::factory()->create();
        $template = $this->template($owner);
        $start = app(StartOnboarding::class);

        $first = $start->handle($template, 'First', 'a@example.com', Carbon::parse('2026-12-01'), $admin);
        $second = $start->handle($template, 'Second', 'b@example.com', Carbon::parse('2026-12-05'), $admin);

        $toggle = app(\App\Actions\ToggleChecklistItem::class);
        $stage = $first->stages()->where('position', 1)->first();
        $toggle->handle($stage, 0, true, $owner);
        $toggle->handle($stage, 1, true, $owner);

        $this->assertSame('done', $first->stages()->where('position', 1)->value('status'));
        $this->assertSame('pending', $second->stages()->where('position', 1)->value('status'));
        $this->assertSame('2026-12-08', $second->stages()->where('position', 1)->first()->due_date->toDateString());
        $this->assertSame(0, $second->progressPercent());
    }
}
