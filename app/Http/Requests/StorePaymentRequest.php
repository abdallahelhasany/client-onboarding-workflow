<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public const METHODS = ['bank_transfer', 'card', 'cash', 'online_wallet'];

    public function authorize(): bool
    {
        return $this->user()->can('recordPayment', $this->route('onboarding'));
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'currency' => ['required', 'string', 'size:3'],
            'method' => ['required', Rule::in(self::METHODS)],
            'reference' => ['nullable', 'string', 'max:120'],
        ];
    }
}
