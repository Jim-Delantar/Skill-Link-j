<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSkill extends Model
{
    protected $fillable = [
        'user_id',
        'skill_id',
        'type',
        'level',
        'description',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    // Lets you write UserSkill::teach()->get() and UserSkill::learn()->get().
    public function scopeTeach(Builder $query): Builder
    {
        return $query->where('type', 'teach');
    }

    public function scopeLearn(Builder $query): Builder
    {
        return $query->where('type', 'learn');
    }
}