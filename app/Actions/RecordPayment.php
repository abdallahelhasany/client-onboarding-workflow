<?php

namespace App\Actions;

use App\Models\ClientOnboarding;
use App\Models\Payment;
use App\Models\User;
use App\Support\AutoAdvanceEvaluator;
use Illuminate\Support\Facades\DB;

class RecordPayment
{
    public function __construct(private AutoAdvanceEvaluator $evaluator) {}

    public function handle(
        ClientOnboarding $onboarding,
        int $amountCents,
        string $currency,
        string $method,
        ?string $reference,
        User $recordedBy
    ): Payment {
        return DB::transaction(function () use ($onboarding, $amountCents, $currency, $method, $reference, $recordedBy) {
            $payment = $onboarding->payments()->create([
                'amount_cents' => $amountCents,
                'currency' => strtoupper($currency),
                'method' => $method,
                'reference' => $reference,
                'recorded_by' => $recordedBy->id,
            ]);

            $this->evaluator->evaluate($onboarding, $recordedBy);

            return $payment;
        });
    }
}
