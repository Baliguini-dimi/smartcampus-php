<?php

namespace App\Services\Grading;

use App\Enums\AssessmentStatus;
use App\Enums\AssessmentType;
use App\Models\ActivityLog;
use App\Models\Assessment;
use App\Models\Course;
use App\Models\Deliberation;
use App\Models\Grade;
use App\Models\GradeChange;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The life of an assessment: draft, submitted, validated, published. */
class AssessmentService
{
    public function __construct(private GradingAccess $access, private ResultService $results) {}

    /** @param  array{type:string, title:string, weight:?int, held_on:?string}  $data */
    public function create(Course $course, array $data, User $user): Assessment
    {
        $course->loadMissing(GradingAccess::COURSE_RELATIONS);
        $this->access->assertTeaches($course, $user);
        $this->access->assertOpen($course->semester);
        $type = AssessmentType::from($data['type']);
        $this->assertTypeAllowed($course, $type);
        $rules = $course->school->rules();

        return Assessment::create([
            'course_id' => $course->id,
            'type' => $type,
            'title' => $data['title'],
            'weight' => $data['weight'] ?? $rules[$type === AssessmentType::Continuous ? 'continuous_weight' : 'exam_weight'],
            'held_on' => $data['held_on'] ?? null,
            'status' => AssessmentStatus::Draft,
        ]);
    }

    /** Only a draft can disappear: an assessment created by mistake would keep the semester incomplete. */
    public function delete(Assessment $assessment, User $user): void
    {
        DB::transaction(function () use ($assessment, $user) {
            $assessment = $this->lockDraft($assessment, $user);
            $assessment->grades()->delete();
            $assessment->delete();
            ActivityLog::record('grades.delete', "Évaluation supprimée : {$assessment->title}");
        });
    }

    /** Students expected on the sheet. A second session only lists those who must retake the subject. */
    public function roster(Assessment $assessment): Collection
    {
        $assessment->loadMissing('course');
        $students = $assessment->course->students();

        return $assessment->type === AssessmentType::Resit
            ? $students->whereIn('id', $this->results->resitStudentIds($assessment->course))->values()
            : $students;
    }

    /** Fingerprint of the marks on the server, to detect a draft written on older data. */
    public function version(Assessment $assessment): string
    {
        return hash('xxh128', $assessment->grades()->orderBy('student_id')->get()
            ->map(fn (Grade $grade) => "{$grade->student_id}:{$grade->score}:".(int) $grade->is_absent.(int) $grade->is_excused)
            ->implode('|'));
    }

    /**
     * Writes the whole sheet, or nothing.
     *
     * @param  array<int|string, array{value?:?string, status?:?string}>  $rows  keyed by student id
     * @return string the new version
     */
    public function saveGrades(Assessment $assessment, array $rows, string $version, User $user): string
    {
        return DB::transaction(function () use ($assessment, $rows, $version, $user) {
            $assessment = $this->lockDraft($assessment, $user);
            abort_if($version !== $this->version($assessment), 409, 'Les notes ont changé sur le serveur. Rechargez la page : votre brouillon est gardé.');

            $roster = $this->roster($assessment)->keyBy('id');
            $grades = $assessment->grades()->get()->keyBy('student_id');
            $errors = [];
            $marks = [];

            foreach ($rows as $studentId => $row) {
                if (! $roster->has($studentId)) {
                    $errors["rows.$studentId"] = 'Cet étudiant n’est pas sur la liste de cette évaluation.';

                    continue;
                }

                try {
                    $marks[$studentId] = Mark::read($row['value'] ?? null, $row['status'] ?? null);
                } catch (\InvalidArgumentException $exception) {
                    $errors["rows.$studentId"] = $exception->getMessage();
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            foreach ($marks as $studentId => $mark) {
                $grade = $grades->get($studentId);

                if ($mark === null) {
                    $grade?->delete();

                    continue;
                }

                $grade ??= new Grade(['assessment_id' => $assessment->id, 'student_id' => $studentId]);
                $grade->fill($mark);

                if ($grade->isDirty()) {
                    $grade->entered_by = $user->id;
                    $grade->save();
                }
            }

            return $this->version($assessment);
        });
    }

    public function submit(Assessment $assessment, User $user): void
    {
        DB::transaction(function () use ($assessment, $user) {
            $assessment = $this->lockDraft($assessment, $user);
            $roster = $this->roster($assessment);
            $missing = $roster->count() - $assessment->grades()->whereIn('student_id', $roster->pluck('id'))->count();

            if ($roster->isEmpty() || $missing > 0) {
                $this->refuse($roster->isEmpty()
                    ? 'Aucun étudiant sur la liste : rien à envoyer.'
                    : "Il manque $missing note(s) : saisissez la note ou cochez l’absence, puis enregistrez.");
            }

            $assessment->update([
                'status' => AssessmentStatus::Submitted, 'submitted_by' => $user->id, 'submitted_at' => now(), 'return_reason' => null,
            ]);
            ActivityLog::record('grades.submit', "Notes envoyées à la validation : {$assessment->title}");
        });
    }

    public function validate(Assessment $assessment, User $user): void
    {
        $this->review($assessment, $user, AssessmentStatus::Submitted, [
            'status' => AssessmentStatus::Validated, 'validated_by' => $user->id, 'validated_at' => now(),
        ], 'grades.validate', 'Notes validées');
    }

    public function sendBack(Assessment $assessment, string $reason, User $user): void
    {
        $this->review($assessment, $user, AssessmentStatus::Submitted, [
            'status' => AssessmentStatus::Draft, 'submitted_by' => null, 'submitted_at' => null, 'return_reason' => $reason,
        ], 'grades.return', 'Notes renvoyées à l’enseignant');
    }

    public function publish(Assessment $assessment, User $user): void
    {
        $this->review($assessment, $user, AssessmentStatus::Validated, [
            'status' => AssessmentStatus::Published, 'published_at' => now(),
        ], 'grades.publish', 'Notes publiées');
    }

    /** After validation a mark only changes here: by a reviewer, with a reason, and the old value is kept. */
    public function correct(Assessment $assessment, Student $student, ?string $value, ?string $status, string $reason, User $user): void
    {
        DB::transaction(function () use ($assessment, $student, $value, $status, $reason, $user) {
            $assessment = $this->lock($assessment);
            $this->access->assertReviewer($assessment, $user);

            if (! in_array($assessment->status, [AssessmentStatus::Validated, AssessmentStatus::Published], true)) {
                $this->refuse('Une correction ne concerne que des notes validées ou publiées.');
            }

            $grade = $assessment->grades()->where('student_id', $student->id)->first();

            if ($grade === null && ! $this->roster($assessment)->contains('id', $student->id)) {
                $this->refuse('Cet étudiant n’est pas sur la liste de cette évaluation.');
            }

            try {
                $mark = Mark::read($value, $status) ?? throw new \InvalidArgumentException('Saisissez la nouvelle note ou l’absence.');
            } catch (\InvalidArgumentException $exception) {
                throw ValidationException::withMessages(['value' => $exception->getMessage()]);
            }

            $old = Mark::label($grade);
            $grade ??= new Grade(['assessment_id' => $assessment->id, 'student_id' => $student->id]);
            $grade->fill($mark);

            if (! $grade->isDirty()) {
                $this->refuse('La nouvelle valeur est identique à l’ancienne.');
            }

            // entered_by stays the person who typed the sheet: the separation rule reads it.
            $grade->save();
            GradeChange::create([
                'grade_id' => $grade->id, 'user_id' => $user->id, 'old_value' => $old, 'new_value' => Mark::label($grade), 'reason' => $reason,
            ]);
            ActivityLog::record('grades.correct', "Note corrigée ({$student->matricule}, {$assessment->title}) : $old vers ".Mark::label($grade));
        });
    }

    private function assertTypeAllowed(Course $course, AssessmentType $type): void
    {
        $deliberated = Deliberation::where('student_group_id', $course->student_group_id)
            ->where('semester_id', $course->semester_id)->where('session', 1)->exists();

        if ($type !== AssessmentType::Resit) {
            if ($deliberated) {
                $this->refuse('La délibération de ce semestre est close : seule une évaluation de deuxième session peut être ajoutée.');
            }

            return;
        }

        if ($this->results->resitStudentIds($course) === []) {
            $this->refuse('Aucun étudiant n’a cette matière à repasser. La délibération de première session doit d’abord être close.');
        }

        if ($course->assessments()->where('type', AssessmentType::Resit)->exists()) {
            $this->refuse('Ce cours a déjà son évaluation de deuxième session.');
        }
    }

    private function review(Assessment $assessment, User $user, AssessmentStatus $from, array $changes, string $action, string $label): void
    {
        DB::transaction(function () use ($assessment, $user, $from, $changes, $action, $label) {
            $assessment = $this->lock($assessment);
            $this->access->assertReviewer($assessment, $user);

            if ($assessment->status !== $from) {
                $this->refuse("Cette action n’est pas possible : l’évaluation est « {$assessment->status->label()} ».");
            }

            $assessment->update($changes);
            ActivityLog::record($action, "$label : {$assessment->title}");
        });
    }

    /** Locks the row, so two requests cannot move the same assessment at once. */
    private function lock(Assessment $assessment): Assessment
    {
        $locked = Assessment::with('course.semester.academicYear')->lockForUpdate()->findOrFail($assessment->id);
        $this->access->assertOpen($locked->course->semester);

        return $locked;
    }

    private function lockDraft(Assessment $assessment, User $user): Assessment
    {
        $assessment->loadMissing('course');
        $this->access->assertTeaches($assessment->course, $user);
        $locked = $this->lock($assessment);

        if ($locked->status !== AssessmentStatus::Draft) {
            $this->refuse('Ces notes sont déjà envoyées : elles ne se modifient plus ici.');
        }

        return $locked;
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['assessment' => $message]);
    }
}
