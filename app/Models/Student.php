<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends SchoolModel
{
    protected $casts = ['birth_date' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enrolments(): HasMany
    {
        return $this->hasMany(Enrolment::class);
    }

    public function currentEnrolment(): HasOne
    {
        return $this->hasOne(Enrolment::class)->whereHas('academicYear', fn ($query) => $query->where('is_current', true));
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(StudentGuardian::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(StudentFile::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(SemesterResult::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(IssuedDocument::class);
    }

    public function fullName(): string
    {
        return mb_strtoupper($this->last_name).' '.$this->first_names;
    }

    public function birthLabel(): string
    {
        return $this->birth_date?->format('d/m/Y') ?? $this->birth_note ?? 'Non renseignée';
    }

    public function isAdult(): bool
    {
        return $this->birth_date !== null && $this->birth_date->age >= 18;
    }

    /** A program head sees only the students of his programs. Permissions are checked before. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->role === Role::ProgramHead) {
            $query->whereHas('enrolments.level.program', fn ($program) => $program->where('head_id', $user->id));
        }
    }
}
