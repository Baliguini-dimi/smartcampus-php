<?php

namespace Tests\Feature\Grading;

use App\Enums\AssessmentStatus;
use App\Enums\Role;
use App\Models\Assessment;
use App\Models\Grade;
use App\Models\GradeChange;
use App\Models\Semester;
use PHPUnit\Framework\Attributes\DataProvider;

class CircuitTest extends GradingTestCase
{
    public function test_the_teacher_creates_an_assessment_with_the_default_weight(): void
    {
        $this->student();
        $this->enter($this->teacher)->post(route('assessments.store'), ['course_id' => $this->course->id, 'type' => 'exam', 'title' => 'Examen final'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('assessments', ['title' => 'Examen final', 'weight' => 60, 'status' => 'draft']);
        $this->get(route('assessments.index'))->assertOk()->assertSee('Examen final');
        $this->get(route('assessments.index', ['cours' => $this->course->id]))->assertOk()->assertSee('Créer et saisir les notes');
        $assessment = $this->inSchool($this->school, fn () => Assessment::firstOrFail());
        $this->get(route('assessments.show', $assessment))->assertOk()->assertSee('sur 1 saisies')->assertSee('inputmode="decimal"', false);
    }

    public function test_marks_are_read_on_the_server_then_sent(): void
    {
        [$a, $b, $c] = [$this->student('Abo'), $this->student('Bamba'), $this->student('Coulibaly')];
        $assessment = $this->assessment($this->course, 'exam', [], 'draft');
        $url = route('grades.store', $assessment);
        $this->enter($this->teacher);

        $this->postJson($url, ['version' => $this->version($assessment), 'rows' => [
            $a->id => ['value' => '12,5', 'status' => ''], $b->id => ['value' => '', 'status' => 'absent'], $c->id => ['value' => '', 'status' => ''],
        ]])->assertOk()->assertJsonStructure(['version']);

        $this->assertDatabaseHas('grades', ['student_id' => $a->id, 'score' => 1250, 'entered_by' => $this->teacher->id]);
        $this->assertDatabaseHas('grades', ['student_id' => $b->id, 'score' => null, 'is_absent' => true]);
        $this->assertDatabaseMissing('grades', ['student_id' => $c->id]);

        $this->post(route('assessments.submit', $assessment))->assertSessionHasErrors('assessment');
        $this->postJson($url, ['version' => $this->version($assessment), 'rows' => [$c->id => ['value' => '', 'status' => 'excused']]])->assertOk();
        $this->post(route('assessments.submit', $assessment))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('assessments', ['id' => $assessment->id, 'status' => 'submitted', 'submitted_by' => $this->teacher->id]);

        $this->postJson($url, ['version' => $this->version($assessment), 'rows' => [$a->id => ['value' => '20']]])->assertUnprocessable();
        $this->assertDatabaseHas('grades', ['student_id' => $a->id, 'score' => 1250]);
    }

    public static function badMarks(): array
    {
        return [['20,01'], ['abc'], ['-1'], ['12,345']];
    }

    #[DataProvider('badMarks')]
    public function test_a_bad_mark_is_refused_with_its_line_and_nothing_is_written(string $value): void
    {
        [$good, $bad] = [$this->student('Abo'), $this->student('Bamba')];
        $assessment = $this->assessment($this->course, 'exam', [], 'draft');

        $this->enter($this->teacher)->postJson(route('grades.store', $assessment), [
            'version' => $this->version($assessment), 'rows' => [$good->id => ['value' => '10'], $bad->id => ['value' => $value]],
        ])->assertUnprocessable()->assertJsonValidationErrors("rows.{$bad->id}");

        $this->assertDatabaseCount('grades', 0);
    }

    public function test_a_draft_written_on_older_marks_does_not_overwrite_the_server(): void
    {
        $student = $this->student();
        $assessment = $this->assessment($this->course, 'exam', [], 'draft');
        $old = $this->version($assessment);
        $this->enter($this->teacher);
        $this->postJson(route('grades.store', $assessment), ['version' => $old, 'rows' => [$student->id => ['value' => '15']]])->assertOk();

        $this->postJson(route('grades.store', $assessment), ['version' => $old, 'rows' => [$student->id => ['value' => '3']]])->assertConflict();
        $this->assertDatabaseHas('grades', ['score' => 1500]);
    }

    public function test_only_the_teacher_of_the_course_enters_and_sends(): void
    {
        $student = $this->student();
        $assessment = $this->assessment($this->course, 'exam', [$student->id => 1200], 'draft');
        $body = ['version' => $this->version($assessment), 'rows' => [$student->id => ['value' => '20']]];
        $create = ['course_id' => $this->course->id, 'type' => 'exam', 'title' => 'X'];

        foreach ([Role::Teacher, Role::ProgramHead, Role::Director, Role::Registrar, Role::Accountant, Role::Student] as $role) {
            $this->enter($this->createMember($this->school, $role));
            $this->postJson(route('grades.store', $assessment), $body)->assertForbidden();
            $this->post(route('assessments.submit', $assessment))->assertForbidden();
            $this->post(route('assessments.store'), $create)->assertForbidden();
            $this->get(route('assessments.show', $assessment))->assertForbidden();
        }

        $this->assertDatabaseHas('grades', ['score' => 1200]);
    }

    public function test_direction_and_program_head_validate_then_publish(): void
    {
        $student = $this->student();

        foreach ([$this->director, $this->head] as $reviewer) {
            $assessment = $this->assessment($this->course, 'exam', [$student->id => 1200], 'submitted');
            $this->enter($reviewer)->get(route('validation.index'))->assertOk()->assertSee('Exam');
            $this->get(route('validation.show', $assessment))->assertOk()->assertSee('Valider les notes');
            $this->post(route('assessments.publish', $assessment))->assertSessionHasErrors('assessment');
            $this->post(route('assessments.validate', $assessment))->assertSessionHasNoErrors();
            $this->post(route('assessments.publish', $assessment))->assertSessionHasNoErrors();
            $this->assertDatabaseHas('assessments', ['id' => $assessment->id, 'status' => 'published', 'validated_by' => $reviewer->id]);
        }
    }

    public function test_others_cannot_validate(): void
    {
        $assessment = $this->assessment($this->course, 'exam', [$this->student()->id => 1200], 'submitted');

        foreach ([$this->teacher, $this->createMember($this->school, Role::Registrar), $this->createMember($this->school, Role::Accountant),
            $this->createMember($this->school, Role::ProgramHead), $this->createMember($this->school, Role::Student)] as $user) {
            $this->enter($user)->post(route('assessments.validate', $assessment))->assertForbidden();
            $this->post(route('assessments.return', $assessment), ['reason' => 'x'])->assertForbidden();
        }

        $this->assertDatabaseHas('assessments', ['status' => 'submitted']);
    }

    public function test_nobody_validates_what_they_entered_sent_or_teach(): void
    {
        $student = $this->student();
        $sent = $this->assessment($this->course, 'continuous', [$student->id => 1200], 'submitted');
        $this->inSchool($this->school, fn () => $sent->update(['submitted_by' => $this->director->id]));
        $this->enter($this->director)->post(route('assessments.validate', $sent))->assertForbidden();

        $entered = $this->assessment($this->course, 'continuous', [$student->id => 1200], 'submitted');
        $this->inSchool($this->school, fn () => Grade::where('assessment_id', $entered->id)->update(['entered_by' => $this->director->id]));
        $this->post(route('assessments.validate', $entered))->assertForbidden();
        $this->get(route('validation.show', $entered))->assertOk()->assertDontSee('Valider les notes');

        $teaching = $this->assessment($this->course, 'exam', [$student->id => 1200], 'submitted');
        $this->inSchool($this->school, fn () => $this->course->update(['teacher_id' => $this->head->id]));
        $this->enter($this->head)->post(route('assessments.validate', $teaching))->assertForbidden();
    }

    public function test_marks_go_back_to_the_teacher_with_a_reason(): void
    {
        $assessment = $this->assessment($this->course, 'exam', [$this->student()->id => 1200], 'submitted');
        $this->enter($this->director)->post(route('assessments.return', $assessment))->assertSessionHasErrors('reason');
        $this->post(route('assessments.return', $assessment), ['reason' => 'Une copie manque'])->assertSessionHasNoErrors();

        $this->enter($this->teacher)->get(route('assessments.show', $assessment))->assertOk()->assertSee('Une copie manque')->assertSee('Envoyer à la validation');
    }

    public function test_a_validated_mark_is_corrected_with_a_reason_and_kept_in_history(): void
    {
        $student = $this->student();
        $assessment = $this->assessment($this->course, 'exam', [$student->id => 800]);
        $url = route('grades.correct', $assessment);
        $body = ['student_id' => $student->id, 'value' => '12', 'reason' => 'Erreur de report'];

        $this->enter($this->teacher)->post($url, $body)->assertForbidden();
        $this->enter($this->director)->post($url, ['reason' => ''] + $body)->assertSessionHasErrors('reason');
        $this->post($url, ['value' => '21'] + $body)->assertSessionHasErrors('value');
        $this->post($url, $body)->assertSessionHasNoErrors();

        $change = $this->inSchool($this->school, fn () => GradeChange::firstOrFail());
        $this->assertSame(['8,00', '12,00', 'Erreur de report', $this->director->id], [$change->old_value, $change->new_value, $change->reason, $change->user_id]);
        $this->assertDatabaseHas('grades', ['score' => 1200, 'entered_by' => $this->teacher->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'grades.correct', 'user_id' => $this->director->id]);
        $this->get(route('validation.show', $assessment))->assertSee('Historique des corrections');
    }

    public function test_nothing_is_written_in_a_closed_semester_or_year(): void
    {
        $student = $this->student();
        $draft = $this->assessment($this->course, 'continuous', [$student->id => 1000], 'draft');
        $validated = $this->assessment($this->course, 'exam', [$student->id => 1000]);
        $body = ['version' => $this->version($draft), 'rows' => [$student->id => ['value' => '20']]];

        foreach (['semester', 'year'] as $closed) {
            $this->inSchool($this->school, function () use ($closed) {
                $semester = Semester::with('academicYear')->firstOrFail();
                $semester->update(['closed_at' => $closed === 'semester' ? now() : null]);
                $semester->academicYear->update(['closed_at' => $closed === 'year' ? now() : null]);
            });

            $this->enter($this->teacher)->postJson(route('grades.store', $draft), $body)->assertUnprocessable()->assertJsonValidationErrors('semester');
            $this->post(route('assessments.submit', $draft))->assertSessionHasErrors('semester');
            $this->post(route('assessments.store'), ['course_id' => $this->course->id, 'type' => 'exam', 'title' => 'X'])->assertSessionHasErrors('semester');
            $this->enter($this->director)->post(route('assessments.publish', $validated))->assertSessionHasErrors('semester');
            $this->post(route('grades.correct', $validated), ['student_id' => $student->id, 'value' => '12', 'reason' => 'x'])->assertSessionHasErrors('semester');
        }

        $this->assertDatabaseHas('grades', ['assessment_id' => $draft->id, 'score' => 1000]);
        $this->assertSame(AssessmentStatus::Validated, $this->inSchool($this->school, fn () => $validated->fresh()->status));
    }

    public function test_the_reviewer_reads_a_summary_before_the_list(): void
    {
        [$a, $b, $c, $d] = array_map(fn ($name) => $this->student($name)->id, ['Abo', 'Bamba', 'Coulibaly', 'Diallo']);
        $assessment = $this->assessment($this->course, 'exam', [$a => 800, $b => 1500, $c => 'absent'], 'submitted');

        $this->enter($this->director)->get(route('validation.show', $assessment))->assertOk()->assertViewHas('summary', [
            'Moyenne des présents' => '11,50', 'Note la plus basse' => '8,00', 'Note la plus haute' => '15,00', 'Absents' => '1', 'Sans note' => '1',
        ]);
    }

    public function test_another_school_finds_nothing(): void
    {
        $student = $this->student();
        $assessment = $this->assessment($this->course, 'exam', [$student->id => 1200], 'submitted');
        $other = $this->createSchool('Autre École');

        $this->enter($this->createMember($other, Role::Director));
        $this->get(route('validation.show', $assessment))->assertNotFound();
        $this->post(route('assessments.validate', $assessment))->assertNotFound();
        $this->post(route('grades.correct', $assessment), ['student_id' => $student->id, 'value' => '1', 'reason' => 'x'])->assertNotFound();
        $this->get(route('deliberations.show', [$this->group(), $this->semester()]))->assertNotFound();
        $this->get(route('documents.show', $student))->assertNotFound();
        $this->post(route('documents.issue'), ['student_id' => $student->id, 'kind' => 'card'])->assertSessionHasErrors('student_id');

        $this->enter($this->createMember($other, Role::Teacher));
        $this->get(route('assessments.show', $assessment))->assertNotFound();
        $this->postJson(route('grades.store', $assessment), ['version' => 'x', 'rows' => [1 => ['value' => '1']]])->assertNotFound();
        $this->post(route('assessments.store'), ['course_id' => $this->course->id, 'type' => 'exam', 'title' => 'X'])->assertSessionHasErrors('course_id');
    }
}
