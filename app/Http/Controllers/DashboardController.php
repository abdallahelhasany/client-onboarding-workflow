<?php

namespace App\Http\Controllers;

use App\Models\ClientOnboarding;
use App\Models\OnboardingStage;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $onboardings = ClientOnboarding::with(['template', 'stages.owner', 'starter'])
            ->latest('start_date')
            ->get();

        $overdueCount = OnboardingStage::query()
            ->where('status', '!=', OnboardingStage::STATUS_DONE)
            ->whereDate('due_date', '<', today())
            ->count();

        return view('dashboard', [
            'onboardings' => $onboardings,
            'overdueCount' => $overdueCount,
            'activeCount' => $onboardings->where('status', ClientOnboarding::STATUS_ACTIVE)->count(),
            'completedCount' => $onboardings->where('status', ClientOnboarding::STATUS_COMPLETED)->count(),
        ]);
    }
}
