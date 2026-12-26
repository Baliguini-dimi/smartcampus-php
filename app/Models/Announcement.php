<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends SchoolModel
{
    protected $casts = [
        'is_urgent' => 'boolean',
        'is_public' => 'boolean',
        'published_at' => 'datetime',
        'expires_on' => 'date',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(StudentGroup::class, 'student_group_id');
    }
}
