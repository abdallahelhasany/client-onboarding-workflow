<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class OnboardingStage extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_DONE = 'done';

    protected $fillable = [
        'client_onboarding_id',
        'name',
        'position',
        'owner_id',
        'due_date',
        'status',
        'auto_condition',
        'checklist',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'checklist' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function onboarding(): BelongsTo
    {
        return $this->belongsTo(ClientOnboarding::class, 'client_onboarding_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(StageEvent::class)->orderBy('created_at');
    }

    public function isDone(): bool
    {
        return $this->status === self::STATUS_DONE;
    }

    public function isBlocked(): bool
    {
        return $this->onboarding->stages()
            ->where('position', '<', $this->position)
            ->where('status', '!=', self::STATUS_DONE)
            ->exists();
    }

    public function isOverdue(?Carbon $today = null): bool
    {
        if ($this->isDone()) {
            return false;
        }

        $today ??= Carbon::today();

        return $this->due_date->startOfDay()->lt($today);
    }

    public function checklistComplete(): bool
    {
        foreach ($this->checklist ?? [] as $item) {
            if (! ($item['done'] ?? false)) {
                return false;
            }
        }

        return true;
    }
}
