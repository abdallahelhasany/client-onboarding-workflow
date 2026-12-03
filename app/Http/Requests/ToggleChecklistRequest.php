<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ToggleChecklistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('stage'));
    }

    public function rules(): array
    {
        return [
            'index' => ['required', 'integer', 'min:0'],
            'done' => ['required', 'boolean'],
        ];
    }
}
