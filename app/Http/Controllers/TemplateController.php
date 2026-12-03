<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTemplateRequest;
use App\Models\OnboardingTemplate;
use App\Models\TemplateStage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TemplateController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', OnboardingTemplate::class);

        return view('templates.index', [
            'templates' => OnboardingTemplate::withCount('stages', 'onboardings')->latest()->get(),
        ]);
    }

    public function create()
    {
        $this->authorize('create', OnboardingTemplate::class);

        return view('templates.create', [
            'users' => User::orderBy('name')->get(),
            'conditions' => TemplateStage::CONDITIONS,
        ]);
    }

    public function store(StoreTemplateRequest $request)
    {
        $data = $request->validated();

        $template = DB::transaction(function () use ($data) {
            $template = OnboardingTemplate::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);

            foreach ($data['stages'] as $i => $stage) {
                $items = array_values(array_filter(
                    array_map('trim', preg_split('/\r?\n/', (string) ($stage['checklist'] ?? '')))
                ));

                $template->stages()->create([
                    'name' => $stage['name'],
                    'position' => $i + 1,
                    'offset_days' => (int) $stage['offset_days'],
                    'default_owner_id' => $stage['default_owner_id'] ?: null,
                    'auto_condition' => $stage['auto_condition'] ?: null,
                    'checklist' => $items,
                ]);
            }

            return $template;
        });

        return redirect()->route('templates.show', $template)->with('status', 'Template created.');
    }

    public function show(OnboardingTemplate $template)
    {
        $this->authorize('view', $template);

        $template->load(['stages.defaultOwner', 'onboardings' => fn ($q) => $q->latest('start_date')->limit(10)]);

        return view('templates.show', ['template' => $template]);
    }
}
