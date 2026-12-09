<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

// Each category is also a STUDY GROUP (e.g. the "Programming" group).
class Category extends Model
{
    protected $fillable = ['name'];

    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class);
    }

    // Every teach/learn entry for a skill in this category = the group's members.
    public function userSkills(): HasManyThrough
    {
        return $this->hasManyThrough(UserSkill::class, Skill::class);
    }

    // Group study sessions held in this category.
    public function groupSessions(): HasManyThrough
    {
        return $this->hasManyThrough(GroupSession::class, Skill::class);
    }

    // True if the user listed at least one skill from this category.
    public function hasMember(User $user): bool
    {
        return $this->userSkills()->where('user_skills.user_id', $user->id)->exists();
    }
}
