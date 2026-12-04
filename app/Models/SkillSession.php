<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SkillSession extends Model
{
    protected $fillable = [
        'learning_request_id',
        'topic',
        'scheduled_at',
        'mode',
        'location_or_link',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
        ];
    }

    public function learningRequest(): BelongsTo
    {
        return $this->belongsTo(LearningRequest::class, 'learning_request_id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class, 'skill_session_id');
    }
}