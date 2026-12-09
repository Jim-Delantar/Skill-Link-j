<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// A student's report about a group session or another student.
class Report extends Model
{
    public const REASONS = [
        'spam' => 'Spam or fake session',
        'inappropriate' => 'Inappropriate content',
        'no_show' => 'Mentor did not show up',
        'fake_credential' => 'Fake credential or false claims',
        'harassment' => 'Harassment or rude behavior',
        'other' => 'Something else',
    ];

    protected $fillable = [
        'reporter_id',
        'reported_user_id',
        'group_session_id',
        'reason',
        'details',
        'status',
        'admin_note',
        'handled_by',
        'handled_at',
    ];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    public function groupSession(): BelongsTo
    {
        return $this->belongsTo(GroupSession::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? ucfirst($this->reason);
    }
}
