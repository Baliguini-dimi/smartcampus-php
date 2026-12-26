<?php

namespace Tests\Feature\Grading;

use App\Enums\Role;
use App\Models\Assessment;
use App\Models\Course;
use App\Models\IssuedDocument;
use App\Models\Program;
use App\Models\SemesterResult;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\User;
use App\Services\DocumentService;

class RecordTest extends GradingTestCase
{
    private User $account;

    private Student $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = $this->createMember($this->school, Role::Student);
        $this->me = $this->student('Kouame', $this->account);
    }

    private function parentOfMine(bool $granted): User
    {
        $parent = $this->createMember($this->school, Role::Guardian);
        $this->inSchool($this->school, fn () => StudentGuardian::create(['student_id' => $this->me->id, 'user_id' => $parent->id, 'granted_at' => $granted ? now() : null]));

        return $parent;
    }

    private function deliberatedResult(): SemesterResult
    {
        $this->close();

        return $this->inSchool($this->school, fn () => SemesterResult::firstOrFail());
    }

    private function issue(array $body): IssuedDocument
    {
        $this->enter($this->director)->post(route('documents.issue'), ['student_id' => $this->me->id] + $body)->assertSessionHasNoErrors();

        return $this->inSchool($this->school, fn () => IssuedDocument::latest('id')->firstOrFail());
    }

    public function test_a_mark_is_invisible_until_published(): void
    {
        $this->assessment($this->course, 'exam', [$this->me->id => 1337]);
        $this->enter($this->account)->get(route('record.grades'))->assertOk()->assertDontSee('13,37')->assertSee('Aucune note publiée');

        $this->assessment($this->course, 'continuous', [$this->me->id => 1442], 'published');
        $this->get(route('record.grades'))->assertSee('14,42')->assertDontSee('13,37');
    }

    public function test_a_result_waits_for_the_publication_of_its_marks(): void
    {
        $this->markAll([$this->me->id => 1400]);
        $result = $this->deliberatedResult();
        $this->enter($this->account)->get(route('record.grades'))->assertDontSee('14,00');
        $this->enter($this->director)->post(route('documents.issue'), ['student_id' => $this->me->id, 'kind' => 'transcript', 'semester_result_id' => $result->id])
            ->assertSessionHasErrors('document');

        $this->inSchool($this->school, fn () => Assessment::query()->update(['status' => 'published']));
        $this->enter($this->account)->get(route('record.grades'))->assertSee('14,00')->assertSee('mention Bien');
    }

    public function test_the_student_space_and_its_readers(): void
    {
        $routes = ['record.grades', 'record.absences', 'record.fees', 'record.documents'];
        $this->enter($this->account);

        foreach ($routes as $route) {
            $this->get(route($route))->assertOk();
        }

        foreach ([Role::Teacher, Role::Director, Role::Registrar, Role::Accountant, Role::Guardian] as $role) {
            $this->enter($this->createMember($this->school, $role));

            foreach ($routes as $route) {
                $this->get(route($route))->assertForbidden();
            }
        }
    }

    public function test_a_parent_reads_only_after_consent(): void
    {
        $this->assessment($this->course, 'exam', [$this->me->id => 1555], 'published');
        $this->enter($this->parentOfMine(false));
        $this->get(route('children.index'))->assertOk()->assertDontSee('KOUAME');
        $this->get(route('children.show', $this->me))->assertForbidden();

        $this->enter($this->parentOfMine(true));
        $this->get(route('children.index'))->assertSee('KOUAME');
        $this->get(route('children.show', $this->me))->assertOk()->assertSee('15,55');

        foreach (['absences', 'frais', 'documents'] as $tab) {
            $this->get(route('children.show', [$this->me, 'tab' => $tab]))->assertOk()->assertDontSee('Demander mon certificat');
        }

        $this->get(route('children.show', $this->student('Traore')))->assertForbidden();
        $this->enter($this->account)->get(route('children.show', $this->me))->assertForbidden();

        $this->enter($this->createMember($this->createSchool('Autre École'), Role::Guardian))->get(route('children.show', $this->me))->assertNotFound();
    }

    public function test_an_adult_student_opens_and_closes_the_access(): void
    {
        $parent = $this->parentOfMine(false);
        $link = $this->inSchool($this->school, fn () => StudentGuardian::firstOrFail());
        $this->enter($this->account)->get(route('guardians.index'))->assertOk()->assertSee('Accès fermé');

        $this->put(route('guardians.toggle', $link), ['granted' => 1])->assertSessionHasNoErrors();
        $this->enter($parent)->get(route('children.show', $this->me))->assertOk();
        $this->enter($this->account)->put(route('guardians.toggle', $link), ['granted' => 0]);
        $this->enter($parent)->get(route('children.show', $this->me))->assertForbidden();

        $stranger = $this->createMember($this->school, Role::Student);
        $this->student('Yao', $stranger);
        $this->enter($stranger)->put(route('guardians.toggle', $link), ['granted' => 1])->assertForbidden();
        $this->enter($this->createMember($this->createSchool('Autre École'), Role::Student))->put(route('guardians.toggle', $link), ['granted' => 1])->assertNotFound();

        $this->inSchool($this->school, fn () => $this->me->update(['birth_date' => today()->subYears(17)]));
        $this->enter($this->account)->put(route('guardians.toggle', $link), ['granted' => 1])->assertForbidden();
    }

    public function test_the_student_asks_for_the_certificate_and_downloads_it(): void
    {
        $this->enter($this->account)->post(route('record.certificate'))->assertSessionHasNoErrors();
        $this->post(route('record.certificate'));
        $document = $this->inSchool($this->school, fn () => IssuedDocument::sole());

        $this->assertSame(['certificate', 'CER-'.now()->year.'-00001'], [$document->kind, $document->number]);
        $this->assertGreaterThanOrEqual(32, strlen($document->code));
        $this->assertArrayNotHasKey('average', $document->snapshot);
        $pdf = $this->get(route('record.download', $document))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $stranger = $this->createMember($this->school, Role::Student);
        $this->student('Yao', $stranger);
        $this->enter($stranger)->get(route('record.download', $document))->assertForbidden();
        $this->enter($this->parentOfMine(false))->get(route('record.download', $document))->assertForbidden();
        $this->enter($this->parentOfMine(true))->get(route('record.download', $document))->assertOk();
        $this->enter($this->teacher)->get(route('record.download', $document))->assertForbidden();
        $this->enter($this->createMember($this->createSchool('Autre École'), Role::Director))->get(route('record.download', $document))->assertNotFound();

        $this->enter($this->director)->post(route('documents.revoke', $document))->assertSessionHasNoErrors();
        $this->get(route('record.download', $document))->assertOk();
        $this->enter($this->account)->get(route('record.download', $document))->assertNotFound();
        $this->get(route('record.documents'))->assertDontSee($document->number);
    }

    public function test_the_team_issues_numbered_documents_and_a_transcript_from_the_snapshot(): void
    {
        $this->markAll([$this->me->id => 1400], 'published');
        $result = $this->deliberatedResult();
        $transcript = $this->issue(['kind' => 'transcript', 'semester_result_id' => $result->id]);

        memory_reset_peak_usage();
        $before = memory_get_usage();
        $start = hrtime(true);
        $pdf = $this->get(route('record.download', $transcript))->assertOk();
        fwrite(STDERR, sprintf("\nTranscript PDF: %.0f ms, +%.0f MB, process peak %.0f MB, %.0f KB\n", (hrtime(true) - $start) / 1e6,
            (memory_get_peak_usage() - $before) / 1048576, memory_get_peak_usage(true) / 1048576, strlen($pdf->getContent()) / 1024));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertSame(1400, $transcript->snapshot['average']);

        $first = $this->issue(['kind' => 'card']);
        $second = $this->issue(['kind' => 'card']);
        $this->assertSame(['00001', '00002'], [substr($first->number, -5), substr($second->number, -5)]);
        $this->assertNotSame($first->code, $second->code);
        $this->assertStringStartsWith('%PDF', $this->get(route('record.download', $first))->getContent());
        $this->get(route('documents.show', $this->me))->assertOk()->assertSee($transcript->number);

        foreach ([Role::Teacher, Role::ProgramHead, Role::Accountant, Role::Student, Role::Guardian] as $role) {
            $this->enter($this->createMember($this->school, $role))->post(route('documents.issue'), ['student_id' => $this->me->id, 'kind' => 'card'])->assertForbidden();
        }
    }

    public function test_the_bts_transcript_says_internal_average(): void
    {
        $this->inSchool($this->school, fn () => Program::firstOrFail()->update(['cycle' => 'bts']));
        $this->markAll([$this->me->id => 1400], 'published');
        $document = $this->issue(['kind' => 'transcript', 'semester_result_id' => $this->deliberatedResult()->id]);

        $html = view('pdf.transcript', ['document' => $document, 'data' => $document->snapshot + ['version' => 1], 'qr' => '', 'url' => url('/verifier/'.$document->code), 'isInternal' => true])->render();
        $this->assertStringContainsString('moyenne interne', $html);
        $this->assertStringContainsString('/verifier/'.$document->code, $html);
        $this->assertStringStartsWith('%PDF', $this->inSchool($this->school, fn () => app(DocumentService::class)->pdf($document)));
    }

    public function test_fees_and_absences_show_the_figures(): void
    {
        $this->inSchool($this->school, function () {
            $enrolment = $this->me->enrolments()->firstOrFail();
            $enrolment->instalments()->create(['label' => 'Tranche 1', 'amount' => 200000, 'due_on' => today()]);
            $session = Course::firstOrFail()->sessions()->create(['held_on' => today(), 'starts_at' => '08:00', 'ends_at' => '10:00']);
            $session->absences()->create(['student_id' => $this->me->id, 'minutes' => 120]);
        });

        $this->enter($this->account)->get(route('record.fees'))->assertOk()->assertSee('Tranche 1');
        $this->get(route('record.absences'))->assertOk()->assertSee('120 min')->assertSee('Non justifiée');
    }
}
