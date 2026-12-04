<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LearningRequest extends Model
{
    protected $fillable = [
        'learner_id',
        'teacher_id',
        'skill_id',
        'message',
        'status',
    ];

    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'learner_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    // Each accepted request gets one scheduled session.
    public function session(): HasOne
    {
        return $this->hasOne(SkillSession::class, 'learning_request_id');
    }
}