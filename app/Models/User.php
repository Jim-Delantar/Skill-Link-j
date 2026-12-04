<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // An average rating is only shown once a person has this many ratings.
    public const MIN_RATINGS_TO_SHOW = 3;

    // 'role' is left out on purpose so nobody can make themselves admin through a form.
    protected $fillable = [
        'name',
        'email',
        'password',
        'course',
        'year_level',
        'bio',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // All skills this user listed (both teach and learn).
    public function userSkills(): HasMany
    {
        return $this->hasMany(UserSkill::class);
    }

    public function teachingSkills(): HasMany
    {
        return $this->hasMany(UserSkill::class)->where('type', 'teach');
    }

    public function learningSkills(): HasMany
    {
        return $this->hasMany(UserSkill::class)->where('type', 'learn');
    }

    // Requests this user sent as a learner.
    public function sentRequests(): HasMany
    {
        return $this->hasMany(LearningRequest::class, 'learner_id');
    }

    // Requests other students sent to this user as a teacher.
    public function receivedRequests(): HasMany
    {
        return $this->hasMany(LearningRequest::class, 'teacher_id');
    }

    public function ratingsReceived(): HasMany
    {
        return $this->hasMany(Rating::class, 'ratee_id');
    }

    public function ratingsGiven(): HasMany
    {
        return $this->hasMany(Rating::class, 'rater_id');
    }

    public function hasEnoughRatings(): bool
    {
        return $this->ratingsReceived()->count() >= self::MIN_RATINGS_TO_SHOW;
    }

    // Returns the average, or null if the person is still "New".
    public function averageRating(): ?float
    {
        if (! $this->hasEnoughRatings()) {
            return null;
        }

        return round((float) $this->ratingsReceived()->avg('rating'), 1);
    }
}