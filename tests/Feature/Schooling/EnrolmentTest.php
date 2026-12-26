<?php

namespace Tests\Feature\Schooling;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Level;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentGroup;
use App\Models\User;
use App\Services\Schooling\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class EnrolmentTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    private function form($school, array $changes = []): array
    {
        return $this->inSchool($school, fn () => [
            'last_name' => 'Yao', 'first_names' => 'Aya Grâce', 'academic_year_id' => AcademicYear::first()->id,
            'level_id' => Level::first()->id, 'student_group_id' => StudentGroup::first()->id,
            'kind' => 'non_affecte', 'status' => 'confirmed', ...$changes,
        ]);
    }

    public function test_registration_gives_a_new_matricule_and_instalments_that_add_up(): void
    {
        $school = $this->createSchool();
        $this->enter($this->createMember($school, Role::Registrar));
        $prefix = today()->subMonths(3)->format('y');

        $this->post('/espace/etudiants', $this->form($school, ['discount' => 100000, 'discount_reason' => 'Fratrie']))->assertSessionHasNoErrors();
        $this->post('/espace/etudiants', $this->form($school, ['last_name' => 'Konan', 'kind' => 'affecte', 'birth_note' => 'vers 2004']))->assertSessionHasNoErrors();

        $this->inSchool($school, function () use ($prefix) {
            [$first, $second] = Student::with('enrolments.instalments')->orderBy('id')->get()->all();
            $this->assertSame(["$prefix-0001", "$prefix-0002"], [$first->matricule, $second->matricule]);
            $this->assertSame([166666, 166666, 166668], $first->enrolments[0]->instalments->pluck('amount')->all());
            $this->assertSame(150000, (int) $second->enrolments[0]->instalments->sum('amount'));
            $this->assertNull($second->birth_date);
            $this->assertTrue($first->enrolments[0]->instalments->every(fn ($item) => $item->due_on->greaterThanOrEqualTo(today())));
        });
    }

    public function test_an_accepted_application_becomes_a_file_only_once(): void
    {
        $school = $this->createSchool();
        $other = $this->createSchool('Autre École');
        $make = fn ($where, string $status, string $reference) => $this->inSchool($where, fn () => Application::create([
            'program_id' => Program::first()->id, 'reference' => $reference, 'last_name' => 'Tano', 'first_names' => 'Ama',
            'phone' => '+2250700000001', 'last_diploma' => 'Baccalauréat', 'status' => $status,
        ]));
        $accepted = $make($school, 'accepted', 'PRE-1');
        $received = $make($school, 'received', 'PRE-2');
        $foreign = $make($other, 'accepted', 'PRE-3');
        $this->enter($this->createMember($school, Role::Registrar));

        $this->get(route('applications.index'))->assertOk()->assertSee('Inscrire cet étudiant');
        $this->get(route('students.create', ['preinscription' => $accepted->id]))->assertOk()->assertSee('value="Tano"', false)->assertSee('PRE-1');
        $this->get(route('students.create', ['preinscription' => $received->id]))->assertRedirect(route('applications.index'));
        $this->get(route('students.create', ['preinscription' => $foreign->id]))->assertNotFound();

        $this->post('/espace/etudiants', $this->form($school, ['application_id' => $received->id]))->assertSessionHasErrors('application_id');
        $this->post('/espace/etudiants', $this->form($school, ['application_id' => $foreign->id]))->assertSessionHasErrors('application_id');
        $this->inSchool($school, fn () => $this->assertSame(0, Student::count()));

        $this->post('/espace/etudiants', $this->form($school, ['application_id' => $accepted->id]))->assertSessionHasNoErrors();
        $this->post('/espace/etudiants', $this->form($school, ['application_id' => $accepted->id]))->assertSessionHasErrors('application_id');
        $this->put(route('applications.update', $accepted), ['status' => 'refused'])->assertSessionHasErrors('status');

        $this->inSchool($school, function () use ($accepted) {
            $this->assertSame(1, Student::count());
            $this->assertSame(Student::first()->id, $accepted->fresh()->student_id);
        });
        $this->get(route('applications.index'))->assertSee('Ouvrir le dossier')->assertDontSee('Inscrire cet étudiant');
    }

    public function test_changing_the_discount_rebuilds_instalments_and_a_reason_is_required(): void
    {
        $school = $this->createSchool();
        $this->enter($this->createMember($school, Role::Registrar));
        $this->post('/espace/etudiants', $this->form($school));
        $enrolment = $this->inSchool($school, fn () => Student::first()->enrolments()->first());
        $form = $this->form($school, ['discount' => 300000]);

        $this->put("/espace/inscriptions/{$enrolment->id}", $form)->assertSessionHasErrors('discount_reason');
        $this->put("/espace/inscriptions/{$enrolment->id}", [...$form, 'discount_reason' => 'Bourse interne'])->assertSessionHasNoErrors();
        $this->inSchool($school, fn () => $this->assertSame(300000, (int) $enrolment->instalments()->sum('amount')));
    }

    public function test_a_student_enrols_once_a_year_and_never_in_a_closed_year(): void
    {
        $school = $this->createSchool();
        $student = $this->createStudent($school);
        $this->enter($this->createMember($school, Role::Registrar));

        $this->post("/espace/etudiants/{$student->id}/inscriptions", $this->form($school))->assertSessionHasErrors('academic_year_id');

        $next = $this->inSchool($school, fn () => AcademicYear::create(['label' => '2027-2028', 'starts_on' => today()->addYear(), 'ends_on' => today()->addMonths(20)]));
        $again = $this->form($school, ['academic_year_id' => $next->id, 'student_group_id' => null]);
        $this->post("/espace/etudiants/{$student->id}/inscriptions", $again)->assertSessionHasNoErrors();
        $this->inSchool($school, fn () => $this->assertSame(2, $student->enrolments()->count()));

        $this->inSchool($school, fn () => $next->update(['closed_at' => now()]));
        $this->post('/espace/etudiants', $this->form($school, ['academic_year_id' => $next->id, 'student_group_id' => null]))->assertSessionHasErrors('year');
        $this->post("/espace/annees/{$next->id}/groupes", ['level_id' => 1, 'name' => 'B', 'capacity' => 10])->assertSessionHasErrors('year');
    }

    public function test_phone_numbers_are_normalised_or_refused(): void
    {
        $this->assertSame('+2250700000000', Phone::normalize('07 00 00 00 00'));
        $this->assertSame('+2252100000000', Phone::normalize('+225 21 00 00 00 00'));
        $this->assertSame('+33100000000', Phone::normalize('0033 1 00 00 00 00'));
        $this->assertNull(Phone::normalize('0900000000'));
        $this->assertNull(Phone::normalize('+225 12'));
    }

    public function test_each_account_gets_its_own_password_and_an_adult_keeps_control_of_parent_access(): void
    {
        $school = $this->createSchool();
        $student = $this->createStudent($school);
        $this->enter($this->createMember($school, Role::Registrar));

        $first = $this->post("/espace/etudiants/{$student->id}/compte", ['email' => 'awa@example.test'])->assertSessionHas('credentials');
        $password = session('credentials')['password'];
        $this->post("/espace/etudiants/{$student->id}/parents", ['name' => 'Parent Test', 'email' => 'parent@example.test'])->assertSessionHasNoErrors();
        $this->assertNotSame($password, session('credentials')['password']);
        $this->assertDatabaseMissing('activity_logs', ['description' => $password]);

        $this->inSchool($school, fn () => $this->assertNull($student->guardians()->first()->granted_at));

        // The student opens the access himself.
        $account = User::where('email', 'awa@example.test')->first();
        $guardian = $this->inSchool($school, fn () => $student->guardians()->first());
        // Another person on another device: the session of the registrar is not reused.
        $this->flushSession();
        $this->enter($account)->get('/espace/mes-parents')->assertOk();
        $this->put("/espace/mes-parents/{$guardian->id}", ['granted' => 1])->assertSessionHasNoErrors();
        $this->inSchool($school, fn () => $this->assertNotNull($guardian->fresh()->granted_at));
    }

    public function test_a_minor_parent_gets_access_at_once(): void
    {
        $school = $this->createSchool();
        $student = $this->createStudent($school);
        $this->inSchool($school, fn () => $student->update(['birth_date' => today()->subYears(17)]));
        $this->enter($this->createMember($school, Role::Registrar));

        $this->post("/espace/etudiants/{$student->id}/parents", ['name' => 'Parent Test', 'email' => 'parent@example.test'])->assertSessionHasNoErrors();
        $this->inSchool($school, fn () => $this->assertNotNull($student->guardians()->first()->granted_at));
    }

    public function test_files_are_private_checked_and_every_reading_is_logged(): void
    {
        Storage::fake('local');
        [$one, $two] = [$this->createSchool('Une'), $this->createSchool('Deux')];
        $student = $this->createStudent($one);
        $this->enter($this->createMember($one, Role::Registrar));
        $address = "/espace/etudiants/{$student->id}/pieces";

        $this->post($address, ['kind' => 'diploma', 'file' => UploadedFile::fake()->create('virus.pdf', 10, 'application/x-msdownload')])->assertSessionHasErrors('file');
        $this->post($address, ['kind' => 'diploma', 'file' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf')])->assertSessionHasErrors('file');
        $this->post($address, ['kind' => 'diploma', 'file' => UploadedFile::fake()->create('bac.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();

        $file = $this->inSchool($one, fn () => $student->files()->first());
        Storage::disk('local')->assertExists($file->path);
        $this->assertStringNotContainsString('bac', $file->path);
        $this->get("/espace/pieces/{$file->id}")->assertOk()->assertDownload();
        $this->assertTrue(ActivityLog::where('action', 'file.view')->exists());

        $this->enter($this->createMember($two, Role::Registrar))->get("/espace/pieces/{$file->id}")->assertNotFound();
    }

    public function test_the_export_holds_the_student_data_without_spreadsheet_formulas(): void
    {
        $school = $this->createSchool();
        $student = $this->createStudent($school);
        $this->inSchool($school, fn () => $student->update(['address' => '=1+1', 'phone' => '+2250700000000']));
        $this->enter($this->createMember($school, Role::Registrar));

        $content = $this->get("/espace/etudiants/{$student->id}/export")->assertOk()->streamedContent();
        $this->assertStringContainsString($student->matricule, $content);
        $this->assertStringContainsString("'=1+1", $content);
        $this->assertStringContainsString("'+2250700000000", $content);
    }
}
