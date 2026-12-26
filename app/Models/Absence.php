<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absence extends SchoolModel
{
    protected $casts = [
        'is_late' => 'boolean',
        'justified_at' => 'datetime',
    ];

    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
