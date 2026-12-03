<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class ClientOnboarding extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'onboarding_template_id',
        'client_name',
        'client_email',
        'start_date',
        'status',
        'started_by',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(OnboardingTemplate::class, 'onboarding_template_id');
    }

    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public function stages(): HasMany
    {
        return $this->hasMany(OnboardingStage::class)->orderBy('position');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function progressPercent(): int
    {
        $total = $this->stages()->count();

        if ($total === 0) {
            return 0;
        }

        $done = $this->stages()->where('status', OnboardingStage::STATUS_DONE)->count();

        return (int) round($done * 100 / $total);
    }

    public function nextOpenStage(): ?OnboardingStage
    {
        return $this->stages()
            ->where('status', '!=', OnboardingStage::STATUS_DONE)
            ->orderBy('position')
            ->get()
            ->first(fn (OnboardingStage $stage) => ! $stage->isBlocked());
    }

    public function overdueStages(?Carbon $today = null): \Illuminate\Support\Collection
    {
        $today ??= Carbon::today();

        return $this->stages()
            ->where('status', '!=', OnboardingStage::STATUS_DONE)
            ->whereDate('due_date', '<', $today)
            ->get();
    }
}
