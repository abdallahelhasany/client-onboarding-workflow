<?php

namespace App\Http\Controllers;

use App\Actions\RecordPayment;
use App\Http\Requests\StorePaymentRequest;
use App\Models\ClientOnboarding;

class PaymentController extends Controller
{
    public function store(StorePaymentRequest $request, ClientOnboarding $onboarding, RecordPayment $recordPayment)
    {
        $data = $request->validated();

        $recordPayment->handle(
            $onboarding,
            (int) round($data['amount'] * 100),
            $data['currency'],
            $data['method'],
            $data['reference'] ?? null,
            $request->user()
        );

        return back()->with('status', 'Payment recorded.');
    }
}
