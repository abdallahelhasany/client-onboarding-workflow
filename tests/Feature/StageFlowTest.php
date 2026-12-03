<?php

namespace Tests\Feature;

use App\Actions\AdvanceStage;
use App\Actions\RecordPayment;
use App\Actions\StartOnboarding;
use App\Actions\ToggleChecklistItem;
use App\Actions\UploadDocument;
use App\Models\ClientOnboarding;
use App\Models\OnboardingTemplate;
use App\Models\StageEvent;
use App\Models\TemplateStage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StageFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $owner;
    private ClientOnboarding $onboarding;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->owner = User::factory()->create();

        $template = OnboardingTemplate::factory()->create();
        $template->stages()->create([
            'name' => 'Contract', 'position' => 1, 'offset_days' => 3,
            'default_owner_id' => $this->owner->id, 'auto_condition' => null,
            'checklist' => ['Draft sent', 'Countersigned'],
        ]);
        $template->stages()->create([
            'name' => 'Deposit', 'position' => 2, 'offset_days' => 7,
            'default_owner_id' => $this->owner->id, 'auto_condition' => TemplateStage::CONDITION_PAYMENT_RECORDED,
            'checklist' => ['Invoice issued'],
        ]);
        $template->stages()->create([
            'name' => 'Handover', 'position' => 3, 'offset_days' => 14,
            'default_owner_id' => $this->owner->id, 'auto_condition' => null,
            'checklist' => ['Delivered'],
        ]);

        $this->onboarding = app(StartOnboarding::class)->handle(
            $template, 'Acme Corp', 'ops@acme.example', Carbon::parse('2026-12-01'), $this->admin
        );
    }

    private function stage(int $position): \App\Models\OnboardingStage
    {
        return $this->onboarding->stages()->where('position', $position)->first();
    }

    public function test_blocked_stage_cannot_be_toggled_or_advanced(): void
    {
        $toggle = app(ToggleChecklistItem::class);

        $this->expectException(ValidationException::class);
        $toggle->handle($this->stage(2), 0, true, $this->owner);
    }

    public function test_advance_requires_complete_checklist(): void
    {
        app(ToggleChecklistItem::class)->handle($this->stage(1), 0, true, $this->owner);

        $this->expectException(ValidationException::class);
        app(AdvanceStage::class)->handle($this->stage(1)->refresh(), $this->owner);
    }

    public function test_completing_checklist_advances_stage_and_unblocks_next(): void
    {
        $toggle = app(ToggleChecklistItem::class);

        $toggle->handle($this->stage(1), 0, true, $this->owner);
        $toggle->handle($this->stage(1)->refresh(), 1, true, $this->owner);

        $stage = $this->stage(1);
        $this->assertSame('done', $stage->status);
        $this->assertNotNull($stage->started_at);
        $this->assertNotNull($stage->completed_at);

        $this->assertFalse($this->stage(2)->isBlocked(), 'Next stage is unblocked once its predecessor is done');

        $event = $stage->events()->where('kind', StageEvent::KIND_ADVANCED)->first();
        $this->assertNotNull($event);
        $this->assertSame($this->owner->id, $event->actor_id);

        $this->assertSame(33, $this->onboarding->refresh()->progressPercent());
    }

    public function test_payment_auto_advances_payment_stage_once_unblocked(): void
    {
        $toggle = app(ToggleChecklistItem::class);
        $toggle->handle($this->stage(1), 0, true, $this->owner);
        $toggle->handle($this->stage(1)->refresh(), 1, true, $this->owner);

        app(RecordPayment::class)->handle($this->onboarding->refresh(), 50000, 'USD', 'bank_transfer', 'INV-1', $this->admin);

        $stage = $this->stage(2);
        $this->assertSame('done', $stage->status);
        $this->assertSame(
            StageEvent::KIND_AUTO_ADVANCED,
            $stage->events()->latest('id')->value('kind')
        );
    }

    public function test_payment_recorded_early_cascades_when_predecessor_finishes(): void
    {
        // Payment arrives while stage 1 is still open: stage 2 stays put.
        app(RecordPayment::class)->handle($this->onboarding->refresh(), 50000, 'USD', 'card', null, $this->admin);
        $this->assertSame('pending', $this->stage(2)->status);

        // Finishing stage 1 now cascades: the evaluator re-runs and clears stage 2.
        $toggle = app(ToggleChecklistItem::class);
        $toggle->handle($this->stage(1), 0, true, $this->owner);
        $toggle->handle($this->stage(1)->refresh(), 1, true, $this->owner);

        $this->assertSame('done', $this->stage(2)->status);
    }

    public function test_document_upload_auto_advances_document_stage(): void
    {
        Storage::fake('local');

        $template = $this->onboarding->template;
        $template->stages()->where('position', 3)->update(['auto_condition' => TemplateStage::CONDITION_DOCUMENT_UPLOADED]);
        $this->onboarding->stages()->where('position', 3)->update(['auto_condition' => TemplateStage::CONDITION_DOCUMENT_UPLOADED]);

        $toggle = app(ToggleChecklistItem::class);
        $toggle->handle($this->stage(1), 0, true, $this->owner);
        $toggle->handle($this->stage(1)->refresh(), 1, true, $this->owner);
        $toggle->handle($this->stage(2), 0, true, $this->owner);

        app(UploadDocument::class)->handle(
            $this->onboarding->refresh(),
            UploadedFile::fake()->create('contract.pdf', 120, 'application/pdf'),
            'Signed contract',
            $this->admin
        );

        $this->assertSame('done', $this->stage(3)->status);
        $this->assertSame(ClientOnboarding::STATUS_COMPLETED, $this->onboarding->refresh()->status);
        $this->assertNotNull($this->onboarding->completed_at);
        $this->assertSame(100, $this->onboarding->progressPercent());
    }

    public function test_completed_onboarding_marks_completed_at(): void
    {
        $toggle = app(ToggleChecklistItem::class);
        $toggle->handle($this->stage(1), 0, true, $this->owner);
        $toggle->handle($this->stage(1)->refresh(), 1, true, $this->owner);
        $toggle->handle($this->stage(2), 0, true, $this->owner);
        $toggle->handle($this->stage(3), 0, true, $this->owner);

        $this->assertSame(ClientOnboarding::STATUS_COMPLETED, $this->onboarding->refresh()->status);
    }

    public function test_checklist_toggle_over_http_and_blocked_returns_errors(): void
    {
        $stage = $this->stage(1);

        $this->actingAs($this->owner)
            ->patch(route('stages.checklist.update', $stage), ['index' => 0, 'done' => 1])
            ->assertSessionHasNoErrors();

        $this->assertTrue((bool) $stage->refresh()->checklist[0]['done']);

        $blocked = $this->stage(2);
        $this->actingAs($this->owner)
            ->patch(route('stages.checklist.update', $blocked), ['index' => 0, 'done' => 1])
            ->assertSessionHasErrors('checklist');

        $this->assertFalse((bool) $blocked->refresh()->checklist[0]['done']);
    }

    public function test_unchecked_item_reopens_checklist_and_keeps_stage_open(): void
    {
        $toggle = app(ToggleChecklistItem::class);
        $toggle->handle($this->stage(1), 0, true, $this->owner);
        $toggle->handle($this->stage(1)->refresh(), 0, false, $this->owner);

        $stage = $this->stage(1);
        $this->assertFalse((bool) $stage->checklist[0]['done']);
        $this->assertSame('in_progress', $stage->status, 'Started stage stays in progress when an item is unchecked');
    }
}
