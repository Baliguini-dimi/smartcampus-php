<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends SchoolModel
{
    protected $casts = [
        'status' => ApplicationStatus::class,
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /** The file opened from this application, once the person is enrolled. */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function canBeEnrolled(): bool
    {
        return $this->status === ApplicationStatus::Accepted && $this->student_id === null;
    }
}
