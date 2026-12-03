<?php

namespace Database\Seeders;

use App\Actions\StartOnboarding;
use App\Actions\ToggleChecklistItem;
use App\Actions\RecordPayment;
use App\Models\OnboardingTemplate;
use App\Models\TemplateStage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Abdallah Elhasany',
            'email' => 'abdallahel7asany@gmail.com',
            'role' => User::ROLE_ADMIN,
            'password' => 'password',
        ]);

        $sara = User::factory()->create(['name' => 'Sara Adel', 'email' => 'sara@example.com', 'role' => User::ROLE_MANAGER, 'password' => 'password']);
        $omar = User::factory()->create(['name' => 'Omar Khaled', 'email' => 'omar@example.com', 'role' => User::ROLE_MANAGER, 'password' => 'password']);
        $laila = User::factory()->create(['name' => 'Laila Samir', 'email' => 'laila@example.com', 'role' => User::ROLE_MEMBER, 'password' => 'password']);

        $template = OnboardingTemplate::create([
            'name' => 'Standard client onboarding',
            'description' => 'Contract, deposit, intake, kickoff, access and handover for every new client.',
        ]);

        $stages = [
            ['name' => 'Contract signed', 'offset_days' => 2, 'owner' => $admin, 'auto' => null,
                'checklist' => ['Draft contract sent', 'Contract countersigned', 'Signed copy filed']],
            ['name' => 'Deposit paid', 'offset_days' => 5, 'owner' => $sara, 'auto' => TemplateStage::CONDITION_PAYMENT_RECORDED,
                'checklist' => ['Deposit invoice issued']],
            ['name' => 'Intake data collected', 'offset_days' => 8, 'owner' => $omar, 'auto' => null,
                'checklist' => ['Intake form sent', 'Brand assets received', 'Access credentials listed']],
            ['name' => 'Kickoff scheduled', 'offset_days' => 10, 'owner' => $sara, 'auto' => null,
                'checklist' => ['Kickoff call booked', 'Agenda shared with client']],
            ['name' => 'Access granted', 'offset_days' => 12, 'owner' => $omar, 'auto' => TemplateStage::CONDITION_DOCUMENT_UPLOADED,
                'checklist' => ['Project workspace created']],
            ['name' => 'Handover', 'offset_days' => 15, 'owner' => $admin, 'auto' => null,
                'checklist' => ['Handover document delivered', 'Client confirmed receipt']],
        ];

        foreach ($stages as $i => $stage) {
            $template->stages()->create([
                'name' => $stage['name'],
                'position' => $i + 1,
                'offset_days' => $stage['offset_days'],
                'default_owner_id' => $stage['owner']->id,
                'auto_condition' => $stage['auto'],
                'checklist' => $stage['checklist'],
            ]);
        }

        $start = app(StartOnboarding::class);
        $toggle = app(ToggleChecklistItem::class);

        $nile = $start->handle($template, 'Nile Textiles Co.', 'ops@niletextiles.example', Carbon::today()->subDays(10), $admin);

        $contract = $nile->stages()->where('position', 1)->first();
        foreach (array_keys($contract->checklist) as $i) {
            $toggle->handle($contract, $i, true, $admin);
        }

        app(RecordPayment::class)->handle($nile->refresh(), 150000, 'USD', 'bank_transfer', 'INV-1042', $sara);

        $start->handle($template, 'Delta Foods', 'hello@deltafoods.example', Carbon::today()->subDays(2), $admin, [
            $template->stages()->where('position', 3)->first()->id => $laila->id,
        ]);

        $start->handle($template, 'Cairo Ceramics', 'info@cairoceramics.example', Carbon::today(), $admin);
    }
}
