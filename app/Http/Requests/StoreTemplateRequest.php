<?php

namespace App\Http\Requests;

use App\Models\TemplateStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\OnboardingTemplate::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'stages' => ['required', 'array', 'min:1'],
            'stages.*.name' => ['required', 'string', 'max:120'],
            'stages.*.offset_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'stages.*.default_owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'stages.*.auto_condition' => ['nullable', Rule::in(TemplateStage::CONDITIONS)],
            'stages.*.checklist' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $stages = collect($this->input('stages', []))
            ->map(fn ($stage) => [
                'name' => trim((string) ($stage['name'] ?? '')),
                'offset_days' => $stage['offset_days'] ?? null,
                'default_owner_id' => $stage['default_owner_id'] ?? null,
                'auto_condition' => $stage['auto_condition'] ?? null,
                'checklist' => $stage['checklist'] ?? null,
            ])
            ->filter(fn ($stage) => $stage['name'] !== '')
            ->values()
            ->all();

        $this->merge(['stages' => $stages]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            foreach ($this->input('stages', []) as $i => $stage) {
                $items = array_filter(array_map('trim', preg_split('/\r?\n/', (string) ($stage['checklist'] ?? ''))));

                if (empty($items) && empty($stage['auto_condition'])) {
                    $validator->errors()->add(
                        "stages.$i.checklist",
                        'A stage needs at least one checklist item or an automatic condition.'
                    );
                }
            }
        });
    }
}
