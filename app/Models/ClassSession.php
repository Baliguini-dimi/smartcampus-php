<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassSession extends SchoolModel
{
    protected $casts = [
        'held_on' => 'date',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }
}
