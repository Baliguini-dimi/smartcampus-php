<?php

namespace Tests\Feature\Grading;

use App\Enums\AssessmentStatus;
use App\Enums\Role;
use App\Models\Assessment;
use App\Models\Course;
use App\Models\Grade;
use App\Models\School;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentGroup;
use App\Models\User;
use App\Services\Grading\AssessmentService;
use App\Services\Grading\ResultService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

abstract class GradingTestCase extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    protected School $school;

    protected User $teacher;

    protected User $director;

    protected User $head;

    protected Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->school = $this->createSchool();
        $this->teacher = $this->createMember($this->school, Role::Teacher);
        $this->director = $this->createMember($this->school, Role::Director);
        $this->head = $this->createMember($this->school, Role::ProgramHead);

        $this->inSchool($this->school, function () {
            Course::query()->update(['teacher_id' => $this->teacher->id]);
            $this->course = Course::with('subject.unit.level.program')->orderBy('id')->firstOrFail();
            $this->course->subject->unit->level->program->update(['head_id' => $this->head->id]);
        });
    }

    protected function group(): StudentGroup
    {
        return $this->inSchool($this->school, fn () => StudentGroup::with('level.program', 'academicYear', 'school')->firstOrFail());
    }

    protected function semester(): Semester
    {
        return $this->inSchool($this->school, fn () => Semester::with('academicYear')->firstOrFail());
    }

    /** @param  array<int, int|string>  $scores  hundredths, "absent" or "excused", keyed by student id */
    protected function assessment(Course $course, string $type, array $scores, string $status = 'validated'): Assessment
    {
        return $this->inSchool($this->school, function () use ($course, $type, $scores, $status) {
            $assessment = Assessment::create([
                'course_id' => $course->id, 'type' => $type, 'title' => ucfirst($type), 'weight' => $type === 'continuous' ? 40 : 60,
                'status' => AssessmentStatus::from($status), 'submitted_by' => $status === 'draft' ? null : $this->teacher->id,
            ]);

            foreach ($scores as $studentId => $score) {
                Grade::create([
                    'assessment_id' => $assessment->id, 'student_id' => $studentId, 'entered_by' => $this->teacher->id,
                    'score' => is_int($score) ? $score : null, 'is_absent' => is_string($score), 'is_excused' => $score === 'excused',
                ]);
            }

            return $assessment;
        });
    }

    /**
     * Continuous assessment and exam in every course. A list gives one mark per course.
     *
     * @param  array<int, int|array<int, int|string>>  $marksByStudent
     */
    protected function markAll(array $marksByStudent, string $status = 'validated'): void
    {
        $courses = $this->inSchool($this->school, fn () => Course::orderBy('id')->get());

        foreach ($courses as $index => $course) {
            $scores = array_map(fn ($marks) => is_array($marks) ? $marks[$index] : $marks, $marksByStudent);
            $this->assessment($course, 'continuous', $scores, $status);
            $this->assessment($course, 'exam', $scores, $status);
        }
    }

    protected function close(int $session = 1): void
    {
        $minutes = ['held_on' => today()->toDateString(), 'jury' => 'Jury test', 'notes' => null];

        $this->inSchool($this->school, fn () => app(ResultService::class)->close($this->group(), $this->semester(), $session, $minutes, false, $this->director));
    }

    protected function version(Assessment $assessment): string
    {
        return $this->inSchool($this->school, fn () => app(AssessmentService::class)->version($assessment));
    }

    protected function student(string $name = 'Koffi', ?User $account = null): Student
    {
        return $this->createStudent($this->school, $name, $account);
    }
}
