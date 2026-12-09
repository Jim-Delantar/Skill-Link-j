<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MentorCredential extends Model
{
    public const TYPES = [
        'certificate' => 'Certificate',
        'portfolio' => 'Portfolio / project',
        'grades' => 'Grades / transcript',
        'experience' => 'Work or org experience',
        'other' => 'Other proof',
    ];

    protected $fillable = [
        'user_id',
        'skill_id',
        'type',
        'title',
        'description',
        'link',
        'file_path',
        'status',
        'admin_note',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    // The admin who approved or rejected it.
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function isImage(): bool
    {
        return $this->file_path !== null
            && in_array(strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp']);
    }
}
