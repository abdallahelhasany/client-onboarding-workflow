<?php

namespace Tests\Feature;

use App\Actions\StartOnboarding;
use App\Models\ClientOnboarding;
use App\Models\OnboardingTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $manager;
    private User $member;
    private ClientOnboarding $onboarding;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $this->member = User::factory()->create(['role' => User::ROLE_MEMBER]);

        $template = OnboardingTemplate::factory()->create();
        $template->stages()->create([
            'name' => 'Contract', 'position' => 1, 'offset_days' => 3,
            'default_owner_id' => $this->member->id, 'auto_condition' => null,
            'checklist' => ['Draft sent'],
        ]);

        $this->onboarding = app(StartOnboarding::class)->handle(
            $template, 'Acme', 'a@acme.example', Carbon::today(), $this->admin
        );
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('onboardings.show', $this->onboarding))->assertRedirect(route('login'));
    }

    public function test_member_cannot_start_onboarding_or_manage_templates(): void
    {
        $this->actingAs($this->member)->get(route('onboardings.create'))->assertForbidden();
        $this->actingAs($this->member)->post(route('onboardings.store'), [])->assertForbidden();
        $this->actingAs($this->member)->get(route('templates.create'))->assertForbidden();

        $this->actingAs($this->manager)->get(route('onboardings.create'))->assertOk();
    }

    public function test_only_owner_or_admin_can_work_a_stage(): void
    {
        $stage = $this->onboarding->stages()->first();
        $stranger = User::factory()->create(['role' => User::ROLE_MANAGER]);

        $this->actingAs($stranger)
            ->patch(route('stages.checklist.update', $stage), ['index' => 0, 'done' => 1])
            ->assertForbidden();

        $this->assertFalse((bool) $stage->refresh()->checklist[0]['done']);

        $this->actingAs($this->member)
            ->patch(route('stages.checklist.update', $stage), ['index' => 0, 'done' => 1])
            ->assertSessionHasNoErrors();

        $this->assertTrue((bool) $stage->refresh()->checklist[0]['done']);
    }

    public function test_member_cannot_record_payments_but_manager_can(): void
    {
        $this->actingAs($this->member)
            ->post(route('onboardings.payments.store', $this->onboarding), [
                'amount' => 100, 'currency' => 'USD', 'method' => 'card',
            ])
            ->assertForbidden();

        $this->actingAs($this->manager)
            ->post(route('onboardings.payments.store', $this->onboarding), [
                'amount' => 100, 'currency' => 'USD', 'method' => 'card',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payments', [
            'client_onboarding_id' => $this->onboarding->id,
            'amount_cents' => 10000,
        ]);
    }

    public function test_document_upload_and_download_flow(): void
    {
        Storage::fake('local');

        $this->actingAs($this->manager)
            ->post(route('onboardings.documents.store', $this->onboarding), [
                'name' => 'Signed contract',
                'file' => UploadedFile::fake()->create('contract.pdf', 64, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $document = $this->onboarding->documents()->first();
        $this->assertSame('Signed contract', $document->name);

        Storage::disk('local')->assertExists($document->path);

        $this->actingAs($this->member)
            ->get(route('documents.show', $document))
            ->assertOk();
    }

    public function test_validation_rejects_bad_payment_amount_and_method(): void
    {
        $this->actingAs($this->manager)
            ->post(route('onboardings.payments.store', $this->onboarding), [
                'amount' => -5, 'currency' => 'USD', 'method' => 'card',
            ])
            ->assertSessionHasErrors('amount');

        $this->actingAs($this->manager)
            ->post(route('onboardings.payments.store', $this->onboarding), [
                'amount' => 10, 'currency' => 'USD', 'method' => 'magic_beans',
            ])
            ->assertSessionHasErrors('method');
    }

    public function test_onboarding_progress_page_renders_stages_and_owner(): void
    {
        $this->actingAs($this->admin)
            ->get(route('onboardings.show', $this->onboarding))
            ->assertOk()
            ->assertSee('Acme')
            ->assertSee('Contract')
            ->assertSee($this->member->name);
    }
}
