<?php

namespace App\Http\Controllers;

use App\Actions\ToggleChecklistItem;
use App\Http\Requests\ToggleChecklistRequest;
use App\Models\OnboardingStage;

class ChecklistItemController extends Controller
{
    public function update(ToggleChecklistRequest $request, OnboardingStage $stage, ToggleChecklistItem $toggle)
    {
        $toggle->handle($stage, (int) $request->integer('index'), $request->boolean('done'), $request->user());

        return back()->with('status', 'Checklist updated.');
    }
}
