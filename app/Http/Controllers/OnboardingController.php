<?php

namespace App\Http\Controllers;

use App\Actions\StartOnboarding;
use App\Http\Requests\StoreOnboardingRequest;
use App\Models\ClientOnboarding;
use App\Models\OnboardingTemplate;
use App\Models\User;
use Illuminate\Support\Carbon;

class OnboardingController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', ClientOnboarding::class);

        return view('onboardings.index', [
            'onboardings' => ClientOnboarding::with(['template', 'stages.owner'])
                ->latest('start_date')
                ->paginate(15),
        ]);
    }

    public function create()
    {
        $this->authorize('create', ClientOnboarding::class);

        return view('onboardings.create', [
            'templates' => OnboardingTemplate::with('stages.defaultOwner')->where('is_active', true)->get(),
            'users' => User::orderBy('name')->get(),
        ]);
    }

    public function store(StoreOnboardingRequest $request, StartOnboarding $startOnboarding)
    {
        $data = $request->validated();

        $template = OnboardingTemplate::findOrFail($data['onboarding_template_id']);

        $owners = collect($data['owners'] ?? [])->filter()->map(fn ($id) => (int) $id)->all();

        $onboarding = $startOnboarding->handle(
            $template,
            $data['client_name'],
            $data['client_email'],
            Carbon::parse($data['start_date']),
            $request->user(),
            $owners
        );

        return redirect()->route('onboardings.show', $onboarding)
            ->with('status', 'Onboarding started for '.$onboarding->client_name.'.');
    }

    public function show(ClientOnboarding $onboarding)
    {
        $this->authorize('view', $onboarding);

        $onboarding->load([
            'template',
            'starter',
            'stages.owner',
            'stages.events.actor',
            'payments.recorder',
            'documents.uploader',
        ]);

        return view('onboardings.show', [
            'onboarding' => $onboarding,
            'paymentMethods' => \App\Http\Requests\StorePaymentRequest::METHODS,
        ]);
    }
}
