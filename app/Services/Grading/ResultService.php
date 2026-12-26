<?php

namespace App\Services\Grading;

use App\Enums\AssessmentStatus;
use App\Enums\AssessmentType;
use App\Enums\Cycle;
use App\Enums\Decision;
use App\Enums\EnrolmentStatus;
use App\Models\ActivityLog;
use App\Models\Assessment;
use App\Models\Course;
use App\Models\Deliberation;
use App\Models\Semester;
use App\Models\SemesterResult;
use App\Models\Student;
use App\Models\StudentGroup;
use App\Models\TeachingUnit;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Gathers the data of a whole group in a fixed number of queries, then lets GradeCalculator count.
 * A closed result is never recalculated: revise() adds a version from the rules and coefficients of its day.
 */
class ResultService
{
    public function __construct(private GradingAccess $access) {}

    /** @return array{rules:array, cycle:Cycle, rows:list<array{student:Student, result:array, missing:bool}>} */
    public function preview(StudentGroup $group, Semester $semester, int $session = 1): array
    {
        $group->loadMissing('level.program', 'academicYear', 'school');
        $this->assertMatches($group, $semester, $session);

        $rules = $group->school->rules();
        $cycle = $group->level->program->cycle;
        $calculator = new GradeCalculator($rules);
        $structure = $this->structure($group, $semester);
        $students = Student::whereHas('enrolments', fn ($query) => $query
            ->where('student_group_id', $group->id)->where('status', EnrolmentStatus::Confirmed))
            ->orderBy('last_name')->orderBy('first_names')->get();
        $first = $session === 2 ? $this->firstSession($group->id, $semester->id) : collect();

        if ($session === 2) {
            $students = $students->filter(fn (Student $student) => in_array($first->get($student->id)?->decision, [Decision::Resit, Decision::Incomplete], true))->values();
        }

        $courses = $this->courses($group->id, $semester->id);
        $rows = [];

        foreach ($students as $student) {
            $required = $session === 2 ? $this->resitSubjects($first->get($student->id))->pluck('id')->all() : [];
            $units = array_map(function (array $unit) use ($student, $courses, $session, $rules, $required) {
                $unit['subjects'] = array_map(fn (array $subject) => $this->withMarks(
                    $subject, $courses->get($subject['id']), $student->id, $session, $rules, in_array($subject['id'], $required, true)
                ), $unit['subjects']);

                return $unit;
            }, $structure);

            $rows[] = ['student' => $student] + $this->compute($calculator, $cycle, $units, $session);
        }

        return ['rules' => $rules, 'cycle' => $cycle, 'rows' => $rows];
    }

    /** @param  array{held_on:string, jury:?string, notes:?string}  $minutes */
    public function close(StudentGroup $group, Semester $semester, int $session, array $minutes, bool $acceptIncomplete, User $user): Deliberation
    {
        return DB::transaction(function () use ($group, $semester, $session, $minutes, $acceptIncomplete, $user) {
            // One closing at a time for a group.
            StudentGroup::whereKey($group->id)->lockForUpdate()->first();
            $this->access->assertOpen($semester);

            if (Deliberation::where(['student_group_id' => $group->id, 'semester_id' => $semester->id, 'session' => $session])->exists()) {
                $this->refuse('Cette délibération est déjà close.');
            }

            $data = $this->preview($group, $semester, $session);

            if ($data['rows'] === []) {
                $this->refuse('Aucun étudiant à délibérer.');
            }

            $missing = count(array_filter($data['rows'], fn ($row) => $row['missing']));

            if ($missing > 0 && ! $acceptIncomplete) {
                $this->refuse("Des notes manquent pour $missing étudiant(s). Complétez-les, ou confirmez la clôture avec la décision « notes incomplètes ».");
            }

            $deliberation = Deliberation::create([
                'student_group_id' => $group->id, 'semester_id' => $semester->id, 'session' => $session,
                'closed_by' => $user->id, 'closed_at' => now(), ...$minutes,
            ]);
            $semester->loadMissing('academicYear');

            foreach ($data['rows'] as $row) {
                $this->store($deliberation, $row['student']->id, $user, $row['result'], $this->snapshot($group, $semester, $session, $data, $row));
            }

            ActivityLog::record('deliberation.close', "Délibération close : {$group->name}, semestre {$semester->number}, session $session");

            return $deliberation;
        });
    }

    /** A motivated correction: same structure and rules as before, marks read again. The old version stays. */
    public function revise(SemesterResult $result, string $reason, User $user): SemesterResult
    {
        return DB::transaction(function () use ($result, $reason, $user) {
            $result = SemesterResult::with('deliberation.semester.academicYear')->lockForUpdate()->findOrFail($result->id);
            $deliberation = $result->deliberation;
            $this->access->assertOpen($deliberation->semester);

            if (! $result->is_latest) {
                $this->refuse('Une version plus récente de ce résultat existe déjà.');
            }

            $snapshot = $result->snapshot;
            $session = $deliberation->session;
            $courses = $this->courses($deliberation->student_group_id, $deliberation->semester_id);
            $changed = false;

            $units = array_map(function (array $unit) use ($result, $courses, $session, $snapshot, &$changed) {
                $unit['subjects'] = array_map(function (array $subject) use ($result, $courses, $session, $snapshot, &$changed) {
                    $fresh = $this->withMarks($subject, $courses->get($subject['id']), $result->student_id, $session, $snapshot['rules'], $subject['resit_required']);
                    $changed = $changed || $this->comparable($fresh['evaluations']) !== $this->comparable($subject['evaluations']);

                    return $fresh;
                }, $unit['subjects']);

                return $unit;
            }, $snapshot['units']);

            if (! $changed) {
                $this->refuse('Aucune note n’a changé : corrigez d’abord la note dans l’évaluation.');
            }

            $computed = $this->compute(new GradeCalculator($snapshot['rules']), Cycle::from($snapshot['program']['cycle']), $units, $session)['result'];
            $result->update(['is_latest' => false]);
            $version = $this->store($deliberation, $result->student_id, $user, $computed,
                array_replace($snapshot, $this->figures($computed)), $result->version + 1, $reason);
            ActivityLog::record('deliberation.revise', "Résultat corrigé ({$snapshot['student']['matricule']}), version {$version->version}");

            return $version;
        });
    }

    /** Subjects to retake in the second session, one entry per student concerned. */
    public function resitList(StudentGroup $group, Semester $semester): Collection
    {
        return $this->firstSession($group->id, $semester->id)->load('student')
            ->map(fn (SemesterResult $result) => ['student' => $result->student, 'subjects' => $this->resitSubjects($result)->pluck('name')->all()])
            ->filter(fn ($entry) => $entry['subjects'] !== [])
            ->values();
    }

    /** @return list<int> */
    public function resitStudentIds(Course $course): array
    {
        return $this->firstSession($course->student_group_id, $course->semester_id)
            ->filter(fn (SemesterResult $result) => $this->resitSubjects($result)->contains('id', $course->subject_id))
            ->keys()->all();
    }

    /**
     * Results a student or a parent may read: none of the marks they are built from is still unpublished.
     *
     * @param  Collection<int, SemesterResult>  $results
     */
    public function released(Collection $results): Collection
    {
        $used = fn (SemesterResult $result) => collect($result->snapshot['units'])->pluck('subjects')->collapse()
            ->pluck('evaluations')->collapse()->pluck('assessment_id')->filter();

        $hidden = Assessment::whereIn('id', $results->flatMap($used)->unique())
            ->where('status', '!=', AssessmentStatus::Published)->pluck('id');

        return $results->filter(fn (SemesterResult $result) => $used($result)->intersect($hidden)->isEmpty())->values();
    }

    /** Strict comparison whatever the order of the stored JSON: a mark that goes from missing to 0 is a change. */
    private function comparable(array $evaluations): array
    {
        return array_map(function (array $evaluation) {
            ksort($evaluation);

            return $evaluation;
        }, $evaluations);
    }

    /** @return Collection<int, SemesterResult> latest first-session results, keyed by student id */
    private function firstSession(int $groupId, int $semesterId): Collection
    {
        return SemesterResult::where('is_latest', true)
            ->whereHas('deliberation', fn ($query) => $query->where(['student_group_id' => $groupId, 'semester_id' => $semesterId, 'session' => 1]))
            ->get()->keyBy('student_id');
    }

    private function resitSubjects(?SemesterResult $result): Collection
    {
        return collect($result?->snapshot['units'] ?? [])->pluck('subjects')->collapse()->where('resit', true)->values();
    }

    private function courses(int $groupId, int $semesterId): Collection
    {
        return Course::where(['student_group_id' => $groupId, 'semester_id' => $semesterId])
            ->with(['assessments' => fn ($query) => $query->orderBy('id'), 'assessments.grades'])
            ->get()
            ->each(fn (Course $course) => $course->assessments->each(
                fn (Assessment $assessment) => $assessment->setRelation('grades', $assessment->grades->keyBy('student_id'))
            ))
            ->keyBy('subject_id');
    }

    private function structure(StudentGroup $group, Semester $semester): array
    {
        return TeachingUnit::where('level_id', $group->level_id)->where('semester_number', $semester->number)
            ->with(['subjects' => fn ($query) => $query->orderBy('code')])->orderBy('code')->get()
            ->map(fn (TeachingUnit $unit) => [
                'code' => $unit->code, 'name' => $unit->name, 'category' => $unit->category, 'credits' => $unit->credits,
                'subjects' => $unit->subjects->map(fn ($subject) => [
                    'id' => $subject->id, 'code' => $subject->code, 'name' => $subject->name, 'coefficient' => $subject->coefficient,
                ])->all(),
            ])->all();
    }

    /**
     * Adds the marks of one student to a subject. A null score means "still missing": an assessment that is not
     * validated yet, or a part of the school's weighting (continuous, exam) that has no assessment at all.
     */
    private function withMarks(array $subject, ?Course $course, int $studentId, int $session, array $rules, bool $resitRequired): array
    {
        $evaluations = [];
        $resitSeen = false;

        foreach ($course?->assessments ?? [] as $assessment) {
            $isResit = $assessment->type === AssessmentType::Resit;

            if ($isResit && $session === 1) {
                continue;
            }

            $isFinal = in_array($assessment->status, [AssessmentStatus::Validated, AssessmentStatus::Published], true);
            $grade = $isFinal ? $assessment->grades->get($studentId) : null;

            if ($isResit && ! $grade) {
                continue;
            }

            $resitSeen = $resitSeen || $isResit;
            $evaluations[] = [
                // Pending assessments carry no id: they never block the publication of a closed result.
                'assessment_id' => $isFinal ? $assessment->id : null,
                'type' => $assessment->type->value, 'title' => $assessment->title, 'weight' => $assessment->weight,
                'score' => Mark::score($grade), 'status' => Mark::status($grade),
            ];
        }

        foreach (['continuous' => 'continuous_weight', 'exam' => 'exam_weight'] as $type => $rule) {
            if ($rules[$rule] > 0 && ! in_array($type, array_column($evaluations, 'type'), true)) {
                $evaluations[] = ['assessment_id' => null, 'type' => $type, 'title' => AssessmentType::from($type)->label(), 'weight' => $rules[$rule], 'score' => null, 'status' => ''];
            }
        }

        return array_replace($subject, [
            'marks' => $evaluations, 'evaluations' => $evaluations,
            'resit_required' => $resitRequired, 'resit_missing' => $resitRequired && ! $resitSeen,
        ]);
    }

    /** @return array{result:array, missing:bool} */
    private function compute(GradeCalculator $calculator, Cycle $cycle, array $units, int $session): array
    {
        $result = $cycle === Cycle::Bts ? $calculator->internal($units) : $calculator->semester($units);
        $resitMissing = collect($result['units'])->pluck('subjects')->collapse()->contains('resit_missing', true);

        if ($resitMissing) {
            $result['decision'] = Decision::Incomplete;
            $result['mention'] = null;
        } elseif ($session === 2 && $result['decision'] === Decision::Resit) {
            $result['decision'] = Decision::Insufficient;
        }

        return ['result' => $result, 'missing' => $result['decision'] === Decision::Incomplete];
    }

    private function figures(array $result): array
    {
        return ['decision' => $result['decision']->value] + $result;
    }

    private function snapshot(StudentGroup $group, Semester $semester, int $session, array $data, array $row): array
    {
        $student = $row['student'];

        return [
            'format' => 1,
            'student' => [
                'id' => $student->id, 'matricule' => $student->matricule, 'last_name' => $student->last_name,
                'first_names' => $student->first_names, 'birth_date' => $student->birthLabel(), 'birth_place' => $student->birth_place,
            ],
            'school' => $group->school->only(['name', 'short_name', 'city', 'address', 'phone', 'email']),
            'program' => ['name' => $group->level->program->name, 'code' => $group->level->program->code, 'cycle' => $data['cycle']->value],
            'level' => $group->level->name,
            'group' => $group->name,
            'year' => $semester->academicYear->label,
            'semester' => $semester->number,
            'session' => $session,
            'rules' => $data['rules'],
        ] + $this->figures($row['result']);
    }

    private function store(Deliberation $deliberation, int $studentId, User $user, array $result, array $snapshot, int $version = 1, ?string $reason = null): SemesterResult
    {
        return SemesterResult::create([
            'deliberation_id' => $deliberation->id, 'student_id' => $studentId, 'created_by' => $user->id,
            'version' => $version, 'is_latest' => true, 'reason' => $reason, 'snapshot' => $snapshot,
            'average' => $result['average'], 'credits' => $result['credits'], 'credits_total' => $result['credits_total'],
            'decision' => $result['decision'], 'mention' => $result['mention'],
        ]);
    }

    private function assertMatches(StudentGroup $group, Semester $semester, int $session): void
    {
        abort_unless((int) $semester->academic_year_id === (int) $group->academic_year_id && in_array($session, [1, 2], true), 404);

        if ($session === 2) {
            if ($group->level->program->cycle === Cycle::Bts) {
                $this->refuse('Les moyennes internes du BTS n’ont pas de deuxième session.');
            }

            if (! Deliberation::where(['student_group_id' => $group->id, 'semester_id' => $semester->id, 'session' => 1])->exists()) {
                $this->refuse('Clôturez d’abord la première session.');
            }
        }
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['deliberation' => $message]);
    }
}
