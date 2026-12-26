<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Semester extends SchoolModel
{
    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'closed_at' => 'datetime',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /** Needs academicYear. */
    public function assertOpen(): void
    {
        $this->academicYear->assertOpen();

        if ($this->closed_at !== null) {
            throw ValidationException::withMessages(['semester' => 'Ce semestre est clôturé : il ne peut plus être modifié.']);
        }
    }
}
