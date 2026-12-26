<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class AcademicYear extends SchoolModel
{
    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'is_current' => 'boolean',
        'closed_at' => 'datetime',
    ];

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(StudentGroup::class);
    }

    public function enrolments(): HasMany
    {
        return $this->hasMany(Enrolment::class);
    }

    public static function current(): ?self
    {
        return self::where('is_current', true)->first();
    }

    /** A closed year is read only. Every write inside a year calls this first. */
    public function assertOpen(): void
    {
        if ($this->closed_at !== null) {
            throw ValidationException::withMessages(['year' => "L’année {$this->label} est clôturée : elle ne peut plus être modifiée."]);
        }
    }
}
