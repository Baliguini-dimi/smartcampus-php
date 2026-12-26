<?php

namespace Tests\Feature\Grading;

use App\Enums\Decision;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\Course;
use App\Models\Level;
use App\Models\Program;
use App\Models\SemesterResult;
use App\Models\Subject;
use App\Services\Grading\ResultService;
use Illuminate\Support\Facades\DB;

class DeliberationTest extends GradingTestCase
{
    private function latestResult(int $studentId): SemesterResult
    {
        return $this->inSchool($this->school, fn () => SemesterResult::where('student_id', $studentId)->where('is_latest', true)->latest('id')->firstOrFail());
    }

    private function form(array $extra = []): array
    {
        return array_replace(['session' => 1, 'held_on' => today()->toDateString()], $extra);
    }

    private function closeUrl(): string
    {
        return route('deliberations.close', [$this->group(), $this->semester()]);
    }

    public function test_the_direction_previews_then_closes_with_a_full_snapshot(): void
    {
        $student = $this->student();
        $this->markAll([$student->id => 1400]);
        $url = route('deliberations.show', [$this->group(), $this->semester()]);

        $this->enter($this->director)->get(route('deliberations.index'))->assertOk()->assertSee('L1 A');
        $this->get($url)->assertOk()->assertSee('14,00')->assertSee('Clôturer la délibération');
        $this->assertDatabaseCount('semester_results', 0);
        $this->post($this->closeUrl(), $this->form())->assertSessionHasNoErrors();

        $result = $this->latestResult($student->id);
        $this->assertSame([1400, 30, 30, Decision::Validated, 'Bien'], [$result->average, $result->credits, $result->credits_total, $result->decision, $result->mention]);
        $snapshot = $result->snapshot;
        $this->assertSame([1, 'licence', 'Licence 1', '2026-2027', 1], [$snapshot['format'], $snapshot['program']['cycle'], $snapshot['level'], $snapshot['year'], $snapshot['semester']]);
        $this->assertSame([$student->matricule, 'École Test', 40], [$snapshot['student']['matricule'], $snapshot['school']['name'], $snapshot['rules']['continuous_weight']]);
        $this->assertSame(1400, $snapshot['units'][0]['subjects'][0]['average']);

        $this->get($url)->assertOk()->assertSee('Procès-verbal');
        $pdf = $this->get(route('deliberations.minutes', $result->deliberation_id))->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->post($this->closeUrl(), $this->form())->assertSessionHasErrors('deliberation');
    }

    public function test_the_list_keeps_earlier_years_and_filters_by_state(): void
    {
        $this->markAll([$this->student()->id => 1400]);
        $this->inSchool($this->school, function () {
            $past = AcademicYear::create(['label' => '2025-2026', 'starts_on' => today()->subMonths(15), 'ends_on' => today()->subMonths(5)]);
            $past->semesters()->create(['number' => 1, 'starts_on' => today()->subMonths(15), 'ends_on' => today()->subMonths(10)]);
            Level::firstOrFail()->groups()->create(['academic_year_id' => $past->id, 'name' => 'Ancien groupe']);
        });
        $past = $this->inSchool($this->school, fn () => AcademicYear::where('label', '2025-2026')->value('id'));
        $index = fn (array $query = []) => $this->get(route('deliberations.index', $query))->assertOk();

        $this->enter($this->director);
        $index()->assertSee('L1 A')->assertDontSee('Ancien groupe');
        $index(['year' => $past])->assertSee('Ancien groupe')->assertSee('Ouverte')->assertDontSee('L1 A');
        $this->inSchool($this->school, fn () => AcademicYear::whereKey($past)->update(['closed_at' => now()]));
        $index(['year' => $past])->assertSee('Non tenue')->assertDontSee('Ouverte');
        $index(['state' => 'open'])->assertSee('L1 A');
        $index(['state' => 'closed'])->assertDontSee('L1 A');
        $this->close();
        $index(['state' => 'closed'])->assertSee('L1 A');
        $index(['state' => 'open'])->assertDontSee('L1 A');
        $index(['program' => 999])->assertDontSee('L1 A');
    }

    public function test_only_the_direction_deliberates(): void
    {
        $this->markAll([$this->student()->id => 1400]);

        foreach ([Role::Registrar, Role::ProgramHead, Role::Teacher, Role::Accountant, Role::Student, Role::Guardian] as $role) {
            $this->enter($this->createMember($this->school, $role));
            $this->get(route('deliberations.index'))->assertForbidden();
            $this->post($this->closeUrl(), $this->form())->assertForbidden();
        }

        $this->assertDatabaseCount('deliberations', 0);
    }

    public function test_missing_marks_need_an_explicit_confirmation(): void
    {
        [$full, $partial] = [$this->student('Abo'), $this->student('Bamba')];
        $this->markAll([$full->id => 1200, $partial->id => [1200, 'excused']]);

        $this->enter($this->director)->post($this->closeUrl(), $this->form())->assertSessionHasErrors('deliberation');
        $this->assertDatabaseCount('semester_results', 0);
        $this->post($this->closeUrl(), $this->form(['accept_incomplete' => 1]))->assertSessionHasNoErrors();

        $this->assertSame(Decision::Validated, $this->latestResult($full->id)->decision);
        $this->assertSame([Decision::Incomplete, null], [$this->latestResult($partial->id)->decision, $this->latestResult($partial->id)->average]);
    }

    public function test_marks_not_yet_validated_count_as_missing(): void
    {
        $this->markAll([$this->student()->id => 1200], 'submitted');
        $rows = $this->inSchool($this->school, fn () => app(ResultService::class)->preview($this->group(), $this->semester())['rows']);

        $this->assertSame(Decision::Incomplete, $rows[0]['result']['decision']);
    }

    public function test_a_closed_result_does_not_move_when_coefficients_change_and_a_correction_adds_a_version(): void
    {
        $student = $this->student();
        // Both subjects go in one unit, so that their coefficients weigh on each other.
        $this->inSchool($this->school, function () {
            [$first, $second] = Subject::with('unit')->orderBy('id')->get()->all();
            $emptied = $second->unit;
            $second->update(['teaching_unit_id' => $first->teaching_unit_id]);
            $emptied->delete();
        });
        $this->markAll([$student->id => [1600, 800]]);
        $this->close();
        $first = $this->latestResult($student->id);
        $this->assertSame(1200, $first->average);

        $this->inSchool($this->school, fn () => Subject::orderBy('id')->firstOrFail()->update(['coefficient' => 10]));
        $this->school->update(['settings' => ['pass_mark' => 1500]]);
        $this->assertSame(1200, $this->latestResult($student->id)->average);

        $url = route('deliberations.revise', $first);
        $this->enter($this->director)->post($url, ['reason' => 'x'])->assertSessionHasErrors('deliberation');

        $exam = $this->inSchool($this->school, fn () => Assessment::where('course_id', $this->course->id)->where('type', 'exam')->firstOrFail());
        $this->post(route('grades.correct', $exam), ['student_id' => $student->id, 'value' => '18', 'reason' => 'Erreur de report'])->assertSessionHasNoErrors();
        $this->assertSame(1200, $this->latestResult($student->id)->average);
        $this->post($url, ['reason' => 'Note corrigée'])->assertSessionHasNoErrors();

        $second = $this->latestResult($student->id);
        // Coefficients of the day (2 and 2), not 10 and 2: (17.20 + 8) / 2.
        $this->assertSame([2, 1260, 'Note corrigée', Decision::Validated], [$second->version, $second->average, $second->reason, $second->decision]);
        $old = $this->inSchool($this->school, fn () => $first->fresh());
        $this->assertSame([1, 1200, false], [$old->version, $old->average, $old->is_latest]);
        $this->post($url, ['reason' => 'x'])->assertSessionHasErrors('deliberation');
    }

    public function test_the_second_session_lists_and_retakes_the_failed_subjects(): void
    {
        [$passes, $fails] = [$this->student('Abo'), $this->student('Bamba')];
        $this->markAll([$passes->id => 1400, $fails->id => [1400, 300]]);
        $math = $this->inSchool($this->school, fn () => Course::orderByDesc('id')->firstOrFail());
        $resit = ['course_id' => $math->id, 'type' => 'resit', 'title' => 'Rattrapage'];
        $this->enter($this->teacher)->post(route('assessments.store'), $resit)->assertSessionHasErrors('assessment');

        $this->close();
        $this->assertSame(Decision::Resit, $this->latestResult($fails->id)->decision);
        $list = $this->inSchool($this->school, fn () => app(ResultService::class)->resitList($this->group(), $this->semester()));
        $this->assertSame([[$fails->id, ['Mathématiques']]], $list->map(fn ($entry) => [$entry['student']->id, $entry['subjects']])->all());

        $this->enter($this->teacher)->post(route('assessments.store'), array_replace($resit, ['type' => 'continuous']))->assertSessionHasErrors('assessment');
        $this->post(route('assessments.store'), array_replace($resit, ['course_id' => $this->course->id]))->assertSessionHasErrors('assessment');
        $this->post(route('assessments.store'), $resit)->assertSessionHasNoErrors();
        $assessment = $this->inSchool($this->school, fn () => Assessment::where('type', 'resit')->firstOrFail());
        $this->get(route('assessments.show', $assessment))->assertOk()->assertSee('BAMBA')->assertDontSee('ABO Awa');
        $this->postJson(route('grades.store', $assessment), ['version' => $this->version($assessment), 'rows' => [$passes->id => ['value' => '10']]])
            ->assertUnprocessable()->assertJsonValidationErrors("rows.{$passes->id}");

        $second = $this->form(['session' => 2]);
        $this->enter($this->director)->post($this->closeUrl(), $second)->assertSessionHasErrors('deliberation');

        $this->enter($this->teacher)->postJson(route('grades.store', $assessment), ['version' => $this->version($assessment), 'rows' => [$fails->id => ['value' => '15']]])->assertOk();
        $this->post(route('assessments.submit', $assessment))->assertSessionHasNoErrors();
        $this->enter($this->director)->post(route('assessments.validate', $assessment))->assertSessionHasNoErrors();
        $this->get(route('deliberations.show', [$this->group(), $this->semester(), 'session' => 2]))->assertOk()->assertSee('BAMBA')->assertDontSee('ABO Awa');
        $this->post($this->closeUrl(), $second)->assertSessionHasNoErrors();

        // Continuous 3 stays, the resit 15 replaces the exam: 10.20. With 14 in the other unit: 12.10.
        $result = $this->latestResult($fails->id);
        $this->assertSame([1210, 30, Decision::Validated, 2], [$result->average, $result->credits, $result->decision, $result->snapshot['session']]);
        $this->assertSame(1, $this->inSchool($this->school, fn () => SemesterResult::where('student_id', $passes->id)->count()));
    }

    public function test_the_bts_keeps_internal_averages_without_credits(): void
    {
        $student = $this->student();
        $this->inSchool($this->school, fn () => Program::firstOrFail()->update(['cycle' => 'bts']));
        $this->markAll([$student->id => [1400, 600]]);
        $this->close();

        $result = $this->latestResult($student->id);
        $this->assertSame([1000, 0, 0, Decision::Validated, 'bts'], [$result->average, $result->credits, $result->credits_total, $result->decision, $result->snapshot['program']['cycle']]);
        $this->enter($this->director)->get(route('deliberations.show', [$this->group(), $this->semester(), 'session' => 2]))->assertSessionHasErrors('deliberation');
    }

    public function test_a_group_of_fifty_with_ten_subjects_stays_cheap(): void
    {
        $this->inSchool($this->school, function () {
            foreach (range(1, 8) as $i) {
                $subject = Subject::create(['teaching_unit_id' => $this->course->subject->teaching_unit_id, 'code' => "S$i", 'name' => "Matière $i", 'coefficient' => 1]);
                Course::create(['subject_id' => $subject->id, 'student_group_id' => $this->course->student_group_id, 'semester_id' => $this->course->semester_id]);
            }
        });
        $marks = [];

        foreach (range(1, 50) as $i) {
            $marks[$this->student("Etudiant$i")->id] = 1200;
        }

        $this->markAll($marks);
        [$group, $semester] = [$this->group(), $this->semester()];

        DB::flushQueryLog();
        DB::enableQueryLog();
        $start = hrtime(true);
        $rows = $this->inSchool($this->school, fn () => app(ResultService::class)->preview($group, $semester)['rows']);
        $milliseconds = (hrtime(true) - $start) / 1e6;
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        fwrite(STDERR, sprintf("\nPreview 50 students x 10 subjects: %d queries, %.0f ms\n", $queries, $milliseconds));
        $this->assertCount(50, $rows);
        $this->assertSame(1200, $rows[0]['result']['average']);
        $this->assertLessThanOrEqual(8, $queries);
    }
}
