<?php

namespace App\Services\Grading;

use App\Enums\AssessmentStatus;
use App\Models\Absence;
use App\Models\Grade;
use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/** Read-only file of one student, for the student and for the parents they allow. */
class RecordService
{
    public function __construct(private ResultService $results) {}

    /** @return array{grades:Collection, results:Collection} published marks grouped by semester, and readable results */
    public function grades(Student $student): array
    {
        $grades = Grade::where('student_id', $student->id)
            ->whereHas('assessment', fn ($query) => $query->where('status', AssessmentStatus::Published))
            ->with('assessment.course.subject', 'assessment.course.semester.academicYear')
            ->get()
            ->sortByDesc(fn (Grade $grade) => $grade->assessment->course->semester->starts_on)
            ->groupBy(function (Grade $grade) {
                $semester = $grade->assessment->course->semester;

                return "{$semester->academicYear->label}, semestre {$semester->number}";
            });

        $results = $student->results()->where('is_latest', true)->with('deliberation')->orderByDesc('id')->get();

        return ['grades' => $grades, 'results' => $this->results->released($results)];
    }

    public function absences(Student $student): LengthAwarePaginator
    {
        return Absence::where('student_id', $student->id)->with('classSession.course.subject')->latest('id')->paginate(30)->withQueryString();
    }

    public function fees(Student $student): Collection
    {
        return $student->enrolments()->with('academicYear', 'instalments', 'payments')->orderByDesc('academic_year_id')->get();
    }

    public function documents(Student $student): Collection
    {
        return $student->documents()->whereNull('revoked_at')->latest('id')->get();
    }
}
