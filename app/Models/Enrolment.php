<?php

namespace App\Models;

use App\Enums\EnrolmentKind;
use App\Enums\EnrolmentStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enrolment extends SchoolModel
{
    protected $casts = [
        'kind' => EnrolmentKind::class,
        'status' => EnrolmentStatus::class,
        'has_scholarship' => 'boolean',
        'enrolled_on' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(StudentGroup::class, 'student_group_id');
    }

    public function instalments(): HasMany
    {
        return $this->hasMany(Instalment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(PaymentReminder::class);
    }

    /** Sum of the instalments, discount included. */
    public function due(): int
    {
        return (int) $this->instalments->sum('amount');
    }

    public function paid(): int
    {
        return (int) $this->payments->whereNull('cancelled_at')->sum('amount');
    }

    public function balance(): int
    {
        return $this->due() - $this->paid();
    }

    /** What should already be paid today. */
    public function overdue(): int
    {
        $expected = (int) $this->instalments->where('due_on', '<', today())->sum('amount');

        return max(0, $expected - $this->paid());
    }
}
