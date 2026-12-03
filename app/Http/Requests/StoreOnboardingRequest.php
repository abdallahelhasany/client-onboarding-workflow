<?php

namespace App\Http\Requests;

use App\Models\OnboardingTemplate;
use Illuminate\Foundation\Http\FormRequest;

class StoreOnboardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\ClientOnboarding::class);
    }

    public function rules(): array
    {
        return [
            'onboarding_template_id' => ['required', 'integer', 'exists:onboarding_templates,id'],
            'client_name' => ['required', 'string', 'max:120'],
            'client_email' => ['required', 'email', 'max:190'],
            'start_date' => ['required', 'date'],
            'owners' => ['nullable', 'array'],
            'owners.*' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $template = OnboardingTemplate::with('stages')->find($this->input('onboarding_template_id'));

            if (! $template) {
                return;
            }

            if (! $template->is_active) {
                $validator->errors()->add('onboarding_template_id', 'This template is archived.');

                return;
            }

            if ($template->stages->isEmpty()) {
                $validator->errors()->add('onboarding_template_id', 'This template has no stages yet.');
            }
        });
    }
}
