<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_onboarding_id',
        'amount_cents',
        'currency',
        'method',
        'reference',
        'recorded_by',
    ];

    public function onboarding(): BelongsTo
    {
        return $this->belongsTo(ClientOnboarding::class, 'client_onboarding_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
