<?php

namespace App\Models;

use App\Enums\EnrolmentStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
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

    /** Direction and registrar see everything they may have to fix; the others only what concerns them. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (in_array($user->role, [Role::Director, Role::Registrar], true)) {
            return;
        }

        $audience = match ($user->role) {
            Role::Student => 'students',
            Role::Guardian => 'guardians',
            default => 'team',
        };
        [$programs, $groups] = self::reachOf($user);

        $query->where(fn (Builder $visible) => $visible
            ->where('author_id', $user->id)
            ->orWhere(fn (Builder $published) => $published
                ->whereIn('audience', ['everyone', $audience])
                ->whereNotNull('published_at')->where('published_at', '<=', now())
                ->where(fn (Builder $date) => $date->whereNull('expires_on')->orWhereDate('expires_on', '>=', today()))
                ->where(fn (Builder $program) => $program->whereNull('program_id')->orWhereIn('program_id', $programs))
                ->where(fn (Builder $group) => $group->whereNull('student_group_id')->orWhereIn('student_group_id', $groups))));
    }

    /** @return array{0: list<int>, 1: list<int>} programs and groups the person belongs to */
    private static function reachOf(User $user): array
    {
        if (in_array($user->role, [Role::Student, Role::Guardian], true)) {
            $enrolments = Enrolment::with('level')
                ->whereIn('status', [EnrolmentStatus::Pending, EnrolmentStatus::Confirmed, EnrolmentStatus::Suspended])
                ->whereHas('academicYear', fn ($year) => $year->where('is_current', true))
                ->whereHas('student', fn ($student) => $user->role === Role::Student
                    ? $student->where('user_id', $user->id)
                    : $student->whereHas('guardians', fn ($guardian) => $guardian->where('user_id', $user->id)->whereNotNull('granted_at')))
                ->get();

            return [$enrolments->pluck('level.program_id')->all(), $enrolments->pluck('student_group_id')->filter()->all()];
        }

        $courses = Course::with('group.level')->where('teacher_id', $user->id)->get();
        $headed = Program::where('head_id', $user->id)->pluck('id');
        $headedGroups = StudentGroup::whereHas('level', fn ($level) => $level->whereIn('program_id', $headed))->pluck('id');

        return [
            $headed->merge($courses->pluck('group.level.program_id'))->unique()->values()->all(),
            $headedGroups->merge($courses->pluck('student_group_id'))->unique()->values()->all(),
        ];
    }
}
