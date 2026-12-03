<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_onboarding_id',
        'name',
        'path',
        'size_bytes',
        'uploaded_by',
    ];

    public function onboarding(): BelongsTo
    {
        return $this->belongsTo(ClientOnboarding::class, 'client_onboarding_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
