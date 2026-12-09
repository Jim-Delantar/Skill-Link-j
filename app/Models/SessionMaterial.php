<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// A slide deck, notes file, or link a mentor shares after a group session.
class SessionMaterial extends Model
{
    protected $fillable = ['group_session_id', 'title', 'link', 'file_path'];

    public function groupSession(): BelongsTo
    {
        return $this->belongsTo(GroupSession::class);
    }

    // File name shown to users, e.g. "slides.pdf".
    public function fileName(): ?string
    {
        return $this->file_path ? basename($this->file_path) : null;
    }
}
