<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemplateStage extends Model
{
    use HasFactory;

    public const CONDITION_PAYMENT_RECORDED = 'payment_recorded';

    public const CONDITION_DOCUMENT_UPLOADED = 'document_uploaded';

    public const CONDITIONS = [
        self::CONDITION_PAYMENT_RECORDED,
        self::CONDITION_DOCUMENT_UPLOADED,
    ];

    protected $fillable = [
        'onboarding_template_id',
        'name',
        'position',
        'offset_days',
        'default_owner_id',
        'auto_condition',
        'checklist',
    ];

    protected function casts(): array
    {
        return [
            'checklist' => 'array',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(OnboardingTemplate::class, 'onboarding_template_id');
    }

    public function defaultOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'default_owner_id');
    }
}
