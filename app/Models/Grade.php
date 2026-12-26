<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grade extends SchoolModel
{
    protected $casts = [
        'is_absent' => 'boolean',
        'is_excused' => 'boolean',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function changes(): HasMany
    {
        return $this->hasMany(GradeChange::class);
    }
}
