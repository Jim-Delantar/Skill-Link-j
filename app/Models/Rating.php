<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// A rating belongs to either a one-on-one session or a group session.
class Rating extends Model
{
    protected $fillable = [
        'skill_session_id',
        'group_session_id',
        'rater_id',
        'ratee_id',
        'rating',
        'comment',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(SkillSession::class, 'skill_session_id');
    }

    public function groupSession(): BelongsTo
    {
        return $this->belongsTo(GroupSession::class, 'group_session_id');
    }

    // The student who gave the rating.
    public function rater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rater_id');
    }

    // The student who received the rating.
    public function ratee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ratee_id');
    }
}
