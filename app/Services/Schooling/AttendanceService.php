<?php

namespace App\Services\Schooling;

use App\Models\Absence;
use App\Models\AcademicYear;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public const LATE_MINUTES = 15;

    /**
     * Saves a roll call. Calling the same class again corrects it.
     *
     * @param  array<int|string, string>  $marks  student id => "absent" or "late"; the others are present
     */
    public function call(User $teacher, Course $course, string $date, string $startsAt, string $endsAt, array $marks): ClassSession
    {
        abort_unless($course->teacher_id === $teacher->id, 403);
        $course->loadMissing('semester.academicYear');
        $course->semester->assertOpen();
        $this->checkMoment($course, $date, $startsAt, $endsAt);

        $students = $course->students()->pluck('id')->all();

        if (array_diff(array_keys($marks), $students)) {
            throw ValidationException::withMessages(['marks' => 'La liste du groupe a changé. Rechargez la page.']);
        }

        return DB::transaction(function () use ($teacher, $course, $date, $startsAt, $endsAt, $marks) {
            $session = ClassSession::where('course_id', $course->id)->whereDate('held_on', $date)->where('starts_at', $startsAt)->lockForUpdate()->first()
                ?? new ClassSession(['course_id' => $course->id, 'held_on' => $date, 'starts_at' => $startsAt]);
            $session->fill(['ends_at' => $endsAt, 'taken_by' => $teacher->id])->save();

            $session->absences()->whereNotIn('student_id', array_keys($marks))->delete();
            $duration = (int) CarbonImmutable::parse($startsAt)->diffInMinutes(CarbonImmutable::parse($endsAt));

            foreach ($marks as $studentId => $mark) {
                // A justification already given stays on the record.
                Absence::updateOrCreate(
                    ['class_session_id' => $session->id, 'student_id' => $studentId],
                    ['is_late' => $mark === 'late', 'minutes' => $mark === 'late' ? min(self::LATE_MINUTES, $duration) : $duration],
                );
            }

            return $session;
        });
    }

    /** @return array{absent_minutes:int, unjustified_minutes:int, lates:int} */
    public function totals(Student $student, ?AcademicYear $year = null): array
    {
        $year ??= AcademicYear::current();
        $absences = $year ? $this->inYear($student->absences()->getQuery(), $year)->get() : collect();

        return [
            'absent_minutes' => (int) $absences->where('is_late', false)->sum('minutes'),
            'unjustified_minutes' => (int) $absences->where('is_late', false)->whereNull('justified_at')->sum('minutes'),
            'lates' => $absences->where('is_late', true)->count(),
        ];
    }

    /** Restricts an absence query to the classes of one academic year. */
    public function inYear(Builder $absences, AcademicYear $year): Builder
    {
        return $absences->whereHas('classSession.course.semester', fn ($semester) => $semester->where('academic_year_id', $year->id));
    }

    private function checkMoment(Course $course, string $date, string $startsAt, string $endsAt): void
    {
        $semester = $course->semester;

        if ($date > today()->toDateString() || $date < $semester->starts_on->toDateString() || $date > $semester->ends_on->toDateString()) {
            throw ValidationException::withMessages(['held_on' => 'La date doit être dans le semestre et ne peut pas être à venir.']);
        }

        if ($startsAt >= $endsAt) {
            throw ValidationException::withMessages(['ends_at' => 'L’heure de fin doit suivre l’heure de début.']);
        }
    }
}
