<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StageEvent extends Model
{
    use HasFactory;

    public const KIND_STARTED = 'started';

    public const KIND_ADVANCED = 'advanced';

    public const KIND_AUTO_ADVANCED = 'auto_advanced';

    public const KIND_CHECKLIST_TOGGLED = 'checklist_toggled';

    public const KIND_REMINDER_SENT = 'reminder_sent';

    protected $fillable = [
        'onboarding_stage_id',
        'actor_id',
        'kind',
        'note',
    ];

    public function stage(): BelongsTo
    {
        return $this->belongsTo(OnboardingStage::class, 'onboarding_stage_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
