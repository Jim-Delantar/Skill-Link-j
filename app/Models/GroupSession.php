<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GroupSession extends Model
{
    // Labels shown for each target level.
    public const LEVELS = [
        'all' => 'All levels',
        'beginner' => 'Beginner',
        'intermediate' => 'Intermediate',
        'advanced' => 'Advanced',
    ];

    protected $fillable = [
        'skill_id',
        'host_id',
        'topic',
        'description',
        'level',
        'scheduled_at',
        'mode',
        'location_or_link',
        'max_participants',
        'status',
        'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    // The mentor running the session.
    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    // The students who joined.
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_session_participants')
            ->withPivot('attended')
            ->withTimestamps();
    }

    // Participants the mentor marked as present.
    public function attendees(): BelongsToMany
    {
        return $this->participants()->wherePivot('attended', true);
    }

    // Slides, notes, and links shared by the mentor.
    public function materials(): HasMany
    {
        return $this->hasMany(SessionMaterial::class)->latest();
    }

    public function hasAttended(User $user): bool
    {
        return $this->attendees()->whereKey($user->id)->exists();
    }

    // The mentor and the students who joined can see the link, materials, and attendance.
    public function isMember(User $user): bool
    {
        return $this->host_id === $user->id || $this->hasParticipant($user);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class, 'group_session_id');
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->level] ?? ucfirst($this->level);
    }

    public function isFull(): bool
    {
        return $this->participants()->count() >= $this->max_participants;
    }

    public function hasParticipant(User $user): bool
    {
        return $this->participants()->whereKey($user->id)->exists();
    }

    // "Recommended for you": upcoming sessions the student can join right now,
    // for skills they listed. Skills they want to LEARN, at THEIR level, come first.
    public static function recommendedFor(User $user, int $limit = 3)
    {
        $mySkills = $user->userSkills()->get();

        if ($mySkills->isEmpty()) {
            return collect();
        }

        $learnLevels = $mySkills->where('type', 'learn')->pluck('level', 'skill_id');

        return static::query()
            ->where('status', 'scheduled')
            ->where('scheduled_at', '>', now())
            ->where('host_id', '!=', $user->id)
            ->whereIn('skill_id', $mySkills->pluck('skill_id')->unique())
            ->whereDoesntHave('participants', fn ($q) => $q->whereKey($user->id))
            ->with(['skill.category', 'host'])
            ->withCount('participants')
            ->orderBy('scheduled_at')
            ->take(30)
            ->get()
            ->filter(fn (self $session) => $session->joinProblem($user) === null)
            ->sortBy(function (self $session) use ($learnLevels) {
                $wantsToLearn = $learnLevels->has($session->skill_id);
                $levelMatch = $wantsToLearn && $learnLevels[$session->skill_id] === $session->level;

                // Lower number = shown first. Then the soonest session wins.
                $score = $levelMatch ? 0 : ($wantsToLearn ? 1 : 2);

                return [$score, $session->scheduled_at->timestamp];
            })
            ->take($limit)
            ->values();
    }

    // Why a session was recommended, shown on the card.
    public function recommendReason(User $user): string
    {
        $mine = $user->userSkills()->where('skill_id', $this->skill_id)->where('type', 'learn')->first();

        if ($mine && $mine->level === $this->level) {
            return "You are learning {$this->skill->name} at this level";
        }

        if ($mine) {
            return "You are learning {$this->skill->name}";
        }

        return "Matches your {$this->skill->name} skill";
    }

    // Returns why the user cannot join, or null if they can.
    // This is where the "segregated by expertise" rule lives.
    public function joinProblem(User $user): ?string
    {
        if ($this->status !== 'scheduled' || $this->scheduled_at->isPast()) {
            return 'This session is no longer open.';
        }

        if ($this->host_id === $user->id) {
            return 'You are the mentor of this session.';
        }

        if ($this->hasParticipant($user)) {
            return 'You already joined this session.';
        }

        if ($this->isFull()) {
            return 'This session is already full.';
        }

        $mySkill = $user->userSkills()->where('skill_id', $this->skill_id);

        if (! $mySkill->exists()) {
            return 'Add ' . $this->skill->name . ' to My Skills first to join this session.';
        }

        if ($this->level !== 'all' && ! $mySkill->where('level', $this->level)->exists()) {
            return 'This session is only for ' . strtolower($this->levelLabel()) . ' level students.';
        }

        return null;
    }
}
