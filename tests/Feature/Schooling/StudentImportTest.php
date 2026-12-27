<?php

namespace Tests\Feature\Schooling;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\Program;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentGroup;
use App\Models\User;
use App\Services\Finance\ArrearsService;
use App\Services\Finance\FinanceStats;
use App\Services\Schooling\StudentImportFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class StudentImportTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    private const HEADER = ['Matricule', 'Nom', 'Prénoms', 'Sexe', 'Date de naissance', 'Téléphone', 'Niveau', 'Groupe', 'Situation', 'Remise', 'Motif de la remise', 'Déjà versé'];

    private School $school;

    private User $director;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = $this->createSchool();
        $this->director = $this->createMember($this->school, Role::Director);
        $this->enter($this->director);
    }

    /** @param  array<string, mixed>  $changes  by column title */
    private function row(array $changes = []): array
    {
        return array_values([...array_fill_keys(self::HEADER, null), 'Nom' => 'Yao', 'Prénoms' => 'Aya', 'Niveau' => 'INFO Licence 1', 'Situation' => 'Non affecté', ...$changes]);
    }

    private function excel(array $rows, array $header = self::HEADER): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'import');
        $writer = new Writer;
        $writer->openToFile($path);
        // Only a cell with a date format is a date for Excel.
        $date = (new Style)->withFormat('dd/mm/yyyy');
        $write = fn (array $row) => Row::fromValuesWithStyles($row, array_filter(array_map(fn ($value) => $value instanceof \DateTimeInterface ? $date : null, $row)));
        $writer->addRows(array_map($write, [$header, ...$rows]));
        $writer->close();

        return new UploadedFile($path, 'etudiants.xlsx', test: true);
    }

    private function upload(UploadedFile $file)
    {
        return $this->post('/espace/etudiants/importer', ['academic_year_id' => $this->year(), 'file' => $file]);
    }

    private function year(): int
    {
        return $this->inSchool($this->school, fn () => AcademicYear::first()->id);
    }

    private function report(): ?array
    {
        return $this->get('/espace/etudiants/importer')->assertOk()->viewData('report');
    }

    private function confirm(array $changes = [])
    {
        return $this->post('/espace/etudiants/importer/confirmer', ['fingerprint' => $this->report()['fingerprint'], ...$changes]);
    }

    private function countStudents(): int
    {
        return $this->inSchool($this->school, fn () => Student::count());
    }

    /** @return list<string> "line column" */
    private function errors(): array
    {
        return array_map(fn ($error) => "{$error['line']} {$error['column']}", $this->report()['errors']);
    }

    public function test_an_excel_sheet_becomes_students_with_their_fees_and_what_they_paid(): void
    {
        $this->upload($this->excel([
            $this->row(['Matricule' => '23-0007', 'Nom' => 'Kouassi', 'Sexe' => 'Femme', 'Date de naissance' => new \DateTimeImmutable('2005-03-12'), 'Téléphone' => 701020304, 'Groupe' => 'l1 a', 'Déjà versé' => '250 000 F CFA']),
            array_fill(0, 12, null),
            $this->row(['Nom' => 'Aka', 'Date de naissance' => 38423]),
            $this->row(['Nom' => 'Bamba', 'Date de naissance' => 'vers 2004', 'Situation' => 'affecté', 'Remise' => 50000, 'Motif de la remise' => 'Fratrie']),
        ]))->assertRedirect('/espace/etudiants/importer')->assertSessionHasNoErrors();

        $report = $this->report();
        $this->assertSame([[], [], 1300000, 250000, ['INFO Licence 1' => 3]], [$report['errors'], $report['warnings'], $report['due'], $report['paid'], $report['levels']]);
        $this->assertSame([2, 4, 5], array_column($report['rows'], 'line'));
        $this->assertSame('2005-03-12', $report['rows'][1]['identity']['birth_date']);
        $this->assertSame(0, $this->countStudents());

        $this->confirm()->assertRedirect()->assertSessionHas('success', '3 étudiants importés.');

        $this->inSchool($this->school, function () {
            $first = Student::with('enrolments.instalments', 'enrolments.payments', 'enrolments.group')->where('matricule', '23-0007')->firstOrFail();
            $this->assertSame(['F', '2005-03-12', '+2250701020304', 'L1 A'], [$first->gender, $first->birth_date->toDateString(), $first->phone, $first->enrolments[0]->group->name]);
            $this->assertSame([600000, 250000, 350000], [$first->enrolments[0]->due(), $first->enrolments[0]->paid(), $first->enrolments[0]->balance()]);

            $payment = Payment::sole();
            $this->assertSame([PaymentMethod::Opening, null, null, $this->director->id], [$payment->method, $payment->cash_session_id, $payment->reference, $payment->received_by]);

            $second = Student::with('enrolments.instalments')->where('last_name', 'Bamba')->firstOrFail();
            $this->assertSame([today()->subMonths(3)->format('y').'-0002', 'vers 2004', 100000], [$second->matricule, $second->birth_note, $second->enrolments[0]->due()]);
        });
        $this->assertTrue(ActivityLog::where('action', 'student.import')->where('school_id', $this->school->id)->exists());
    }

    public function test_money_taken_over_lowers_the_debt_but_is_not_money_of_today(): void
    {
        $this->upload($this->excel([$this->row(['Déjà versé' => 600000]), $this->row(['Nom' => 'Bamba'])]));
        $this->confirm()->assertSessionHasNoErrors();

        $this->inSchool($this->school, function () {
            $stats = app(FinanceStats::class);
            $this->assertSame(600000, $stats->totals()['collected']);
            $this->assertSame(0, array_sum(array_column($stats->monthly(), 'value')));
            $this->assertSame([], $stats->byMethod());
            $this->travel(2)->days();
            $this->assertSame(1, app(ArrearsService::class)->total()['count']);
            $this->travelBack();
        });

        $this->enter($this->createMember($this->school, Role::Accountant));
        $figures = $this->get('/espace')->assertOk()->viewData('figures');
        $this->assertStringStartsWith('0', collect($figures)->firstWhere('label', 'Encaissé aujourd’hui')['value']);
        $enrolment = $this->inSchool($this->school, fn () => Enrolment::whereDoesntHave('payments')->firstOrFail());
        $this->get("/espace/paiements/nouveau?enrolment={$enrolment->id}")->assertDontSee('Reprise');
        $this->post('/espace/paiements', ['enrolment_id' => $enrolment->id, 'amount' => 1000, 'method' => 'opening', 'reference' => 'X', 'submission_token' => Str::random(40)])->assertSessionHasErrors('method');
    }

    public function test_every_mistake_is_shown_with_its_line_and_nobody_is_registered(): void
    {
        $this->inSchool($this->school, fn () => StudentGroup::first()->update(['capacity' => 1]));
        $this->upload($this->excel([
            $this->row(['Nom' => null]),
            $this->row(['Date de naissance' => '31/02/2005', 'Téléphone' => '12']),
            $this->row(['Niveau' => 'Licence 9', 'Situation' => 'peut-être']),
            $this->row(['Nom' => 'Aka', 'Remise' => 700000, 'Motif de la remise' => 'Erreur']),
            $this->row(['Nom' => 'Beda', 'Déjà versé' => 600001]),
            $this->row(['Nom' => 'Coulibaly', 'Déjà versé' => 'beaucoup']),
            $this->row(['Nom' => 'Dago', 'Matricule' => 'A/1', 'Remise' => 1000]),
            $this->row(['Nom' => 'Ehui', 'Matricule' => 'B-1', 'Groupe' => 'L1 A']),
            $this->row(['Nom' => 'Fofana', 'Matricule' => 'b-1', 'Groupe' => 'L1 A']),
            $this->row(['Nom' => 'Gnagne', 'Groupe' => 'Z']),
        ]));

        $this->assertEqualsCanonicalizing([
            '2 Nom', '3 Date de naissance', '3 Téléphone', '4 Niveau', '4 Situation', '5 Remise', '6 Déjà versé', '7 Déjà versé',
            '8 Matricule', '8 Motif de la remise', '10 Matricule', '10 Groupe', '11 Groupe',
        ], $this->errors());
        $this->get('/espace/etudiants/importer')->assertSee('13 erreurs trouvées.')->assertDontSee('Importer 10 étudiants');
        $this->confirm(['same_names' => 1])->assertSessionHasErrors('import');
        $this->assertSame(0, $this->countStudents());
    }

    public function test_the_same_person_is_refused_in_the_file_and_questioned_against_the_school(): void
    {
        $this->createStudent($this->school, 'Koffi');
        $this->upload($this->excel([$this->row(['Matricule' => 'T0001']), $this->row(['Nom' => 'Aka', 'Date de naissance' => '01/02/2004']), $this->row(['Nom' => 'AKA', 'Date de naissance' => '2004-02-01'])]));
        $this->assertSame(['2 Matricule', '4 Nom'], $this->errors());

        $this->upload($this->excel([$this->row(['Nom' => 'KOFFI', 'Prénoms' => 'Awa  Marie', 'Date de naissance' => '12/03/2005'])]));
        $this->assertSame([], $this->errors());
        $this->confirm()->assertSessionHasErrors('same_names');
        $this->assertSame(1, $this->countStudents());
        $this->confirm(['same_names' => 1])->assertSessionHasNoErrors();
        $this->assertSame(2, $this->countStudents());
    }

    public function test_a_change_after_the_check_stops_the_whole_import(): void
    {
        $this->upload($this->excel([$this->row(), $this->row(['Nom' => 'Aka', 'Matricule' => 'T0001'])]));
        $fingerprint = $this->report()['fingerprint'];
        $this->createStudent($this->school);

        $this->post('/espace/etudiants/importer/confirmer', ['fingerprint' => $fingerprint])->assertSessionHasErrors('import');
        $this->assertSame(1, $this->countStudents());
    }

    public function test_an_import_runs_once_and_expires(): void
    {
        $this->upload($this->excel([$this->row()]));
        $fingerprint = $this->report()['fingerprint'];
        $this->confirm()->assertSessionHasNoErrors();
        $this->post('/espace/etudiants/importer/confirmer', ['fingerprint' => $fingerprint])->assertSessionHasErrors('import');
        $this->assertSame(1, $this->countStudents());

        $this->upload($this->excel([$this->row(['Nom' => 'Secret'])]));
        $this->assertStringNotContainsString('Secret', Cache::get("student-import:{$this->school->id}:{$this->director->id}"));
        $this->travel(31)->minutes();
        $this->assertNull($this->report());
    }

    public function test_given_matricules_never_collide_with_automatic_ones(): void
    {
        $prefix = today()->subMonths(3)->format('y');
        $this->upload($this->excel([
            $this->row(), $this->row(['Nom' => 'Aka', 'Matricule' => "$prefix-INF-0009"]), $this->row(['Nom' => 'Beda', 'Matricule' => "$prefix-0001"]), $this->row(['Nom' => 'Dago']),
        ]));
        $this->confirm()->assertSessionHasNoErrors();

        $this->assertSame(["$prefix-0001", "$prefix-0002", "$prefix-0003", "$prefix-INF-0009"], $this->inSchool($this->school, fn () => Student::orderBy('matricule')->pluck('matricule')->all()));
    }

    public function test_a_french_csv_is_read_and_other_files_are_refused(): void
    {
        $csv = mb_convert_encoding("Nom;Prénoms;Niveau;Situation;Déjà versé\r\nN’Guessan;Zoé;Informatique, Licence 1;Affecté;\"100 000\"\r\n", 'Windows-1252', 'UTF-8');
        $this->upload(UploadedFile::fake()->createWithContent('liste.csv', $csv))->assertSessionHasNoErrors();
        $this->confirm()->assertSessionHasNoErrors();
        $this->assertSame(['N’Guessan', 'Zoé'], $this->inSchool($this->school, fn () => array_values(Student::sole()->only('last_name', 'first_names'))));

        $this->upload(UploadedFile::fake()->createWithContent('liste.xlsx', 'PK not a workbook'))->assertSessionHasErrors('file');
        $this->upload(UploadedFile::fake()->createWithContent('liste.pdf', '%PDF'))->assertSessionHasErrors('file');
        $this->upload($this->excel([]))->assertSessionHasErrors('file');
        $this->upload($this->excel([['Yao']], ['Nom']))->assertSessionHasErrors('file');
        $this->upload($this->excel([$this->row()], [...array_slice(self::HEADER, 0, 11), 'Couleur']))->assertSessionHasErrors('file');
        $this->upload($this->excel(array_fill(0, 501, $this->row())))->assertSessionHasErrors('file');
    }

    public function test_the_template_lists_only_this_school_and_can_be_sent_back(): void
    {
        $other = $this->createSchool('Autre');
        $this->inSchool($other, fn () => Program::first()->update(['code' => 'SECRET']));
        $response = $this->get('/espace/etudiants/importer/modele?academic_year_id='.$this->year())->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'modele');
        file_put_contents($path, $response->streamedContent());

        $reader = new Reader;
        $reader->open($path);
        $sheets = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $sheets[$sheet->getName()][] = $row->toArray();
            }
        }

        $reader->close();
        $this->assertSame(['Étudiants', 'Niveaux et groupes', 'Mode d’emploi'], array_keys($sheets));
        $this->assertSame(array_column(StudentImportFile::COLUMNS, 0), $sheets['Étudiants'][0]);
        $this->assertSame(['INFO Licence 1', 'L1 A'], array_slice($sheets['Niveaux et groupes'][1], 0, 2));
        $this->assertStringNotContainsString('SECRET', json_encode($sheets));

        // The example of the guide is a valid student.
        $this->upload($this->excel([array_column(array_slice($sheets['Mode d’emploi'], 1), 3)], $sheets['Étudiants'][0]))->assertSessionHasNoErrors();
        $this->assertSame([], $this->report()['errors']);
    }

    public function test_only_the_direction_of_the_school_may_import(): void
    {
        $other = $this->createSchool('Autre');
        $foreign = $this->inSchool($other, fn () => AcademicYear::first()->id);
        $this->post('/espace/etudiants/importer', ['academic_year_id' => $foreign, 'file' => $this->excel([$this->row()])])->assertSessionHasErrors('academic_year_id');
        $this->get("/espace/etudiants/importer/modele?academic_year_id=$foreign")->assertSessionHasErrors('academic_year_id');

        foreach ([Role::Registrar, Role::Accountant, Role::Teacher] as $role) {
            $this->enter($this->createMember($this->school, $role));
            $this->get('/espace/etudiants/importer')->assertForbidden();
            $this->upload($this->excel([$this->row()]))->assertForbidden();
            $this->post('/espace/etudiants/importer/confirmer')->assertForbidden();
        }
    }
}
