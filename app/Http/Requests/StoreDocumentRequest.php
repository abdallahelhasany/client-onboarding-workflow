<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('uploadDocument', $this->route('onboarding'));
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:190'],
            'file' => ['required', 'file', 'max:10240'],
        ];
    }
}
