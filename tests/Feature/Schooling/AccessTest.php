<?php

namespace Tests\Feature\Schooling;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Course;
use App\Models\Level;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    public function test_every_screen_opens_for_the_people_allowed(): void
    {
        $school = $this->createSchool();
        $this->createStudent($school, 'Kouassi');
        $student = $this->createStudent($school, 'Traore');
        $director = $this->createMember($school, Role::Director);
        [$year, $program, $level, $enrolment] = $this->inSchool($school, fn () => [
            AcademicYear::first(), Program::first(), Level::first(), $student->enrolments()->first(),
        ]);

        $this->enter($director);

        foreach ([
            '/espace/annees', "/espace/annees/{$year->id}", '/espace/filieres', '/espace/filieres/creer', "/espace/filieres/{$program->id}",
            "/espace/filieres/{$program->id}/modifier", "/espace/niveaux/{$level->id}", '/espace/etudiants', '/espace/etudiants?q=awa+kou&status=confirmed',
            '/espace/etudiants/inscrire', "/espace/etudiants/{$student->id}", "/espace/etudiants/{$student->id}/modifier", "/espace/inscriptions/{$enrolment->id}",
            '/espace/preinscriptions', '/espace/emploi-du-temps', '/espace/emploi-du-temps/creer', '/espace/absences', '/espace/equipe',
            '/espace/equipe/creer', "/espace/equipe/{$director->id}", '/espace/reglages', '/espace/journal', '/espace/annonces', '/espace/annonces/creer',
            '/espace/messages', '/espace/messages/nouveau',
        ] as $address) {
            $this->get($address)->assertOk();
        }
    }

    public function test_roles_without_the_permission_are_refused(): void
    {
        $school = $this->createSchool();
        $student = $this->createStudent($school);

        $refused = [
            [Role::Teacher, ['/espace/etudiants', '/espace/annees', '/espace/filieres', '/espace/absences', '/espace/equipe', '/espace/journal', '/espace/annonces/creer']],
            [Role::Accountant, ["/espace/etudiants/{$student->id}", '/espace/preinscriptions', '/espace/emploi-du-temps/creer', '/espace/appel']],
            [Role::Registrar, ['/espace/equipe', '/espace/reglages', '/espace/journal', '/espace/appel']],
            [Role::ProgramHead, ['/espace/etudiants/inscrire', '/espace/preinscriptions', '/espace/annees', "/espace/etudiants/{$student->id}/export"]],
            [Role::Student, ['/espace/etudiants', "/espace/etudiants/{$student->id}", '/espace/absences']],
            [Role::Guardian, ['/espace/etudiants', '/espace/filieres', '/espace/mes-parents']],
        ];

        foreach ($refused as [$role, $addresses]) {
            $this->enter($this->createMember($school, $role));

            foreach ($addresses as $address) {
                $this->get($address)->assertForbidden();
            }
        }
    }

    public function test_a_program_head_sees_only_his_programs_and_students(): void
    {
        $school = $this->createSchool();
        $student = $this->createStudent($school);
        $head = $this->createMember($school, Role::ProgramHead);
        [$program, $level] = $this->inSchool($school, fn () => [Program::first(), Level::first()]);
        $this->enter($head);

        $this->get("/espace/filieres/{$program->id}")->assertForbidden();
        $this->get("/espace/niveaux/{$level->id}")->assertForbidden();
        $this->get("/espace/etudiants/{$student->id}")->assertForbidden();
        $this->get('/espace/etudiants')->assertOk()->assertDontSee('KOFFI');

        $this->inSchool($school, fn () => $program->update(['head_id' => $head->id]));

        $this->get("/espace/filieres/{$program->id}")->assertOk();
        $this->get("/espace/niveaux/{$level->id}")->assertOk();
        $this->get("/espace/etudiants/{$student->id}")->assertOk()->assertDontSee('Comptes de connexion');
        $this->put("/espace/filieres/{$program->id}", [])->assertForbidden();
    }

    public function test_records_of_another_school_do_not_exist(): void
    {
        [$one, $two] = [$this->createSchool('Une'), $this->createSchool('Deux')];
        $other = $this->createStudent($two, 'Traore');
        $outsider = $this->createMember($two, Role::Teacher);
        [$year, $program, $level, $course, $application, $enrolment] = $this->inSchool($two, fn () => [
            AcademicYear::first(), Program::first(), Level::first(), Course::first(),
            Application::create(['program_id' => Program::first()->id, 'reference' => 'P-1', 'last_name' => 'Bamba', 'first_names' => 'Ali', 'phone' => '+22500000000', 'status' => 'received']),
            $other->enrolments()->first(),
        ]);
        $this->enter($this->createMember($one, Role::Director));

        foreach ([
            "/espace/annees/{$year->id}", "/espace/filieres/{$program->id}", "/espace/niveaux/{$level->id}", "/espace/etudiants/{$other->id}",
            "/espace/etudiants/{$other->id}/export", "/espace/inscriptions/{$enrolment->id}", "/espace/equipe/{$outsider->id}",
        ] as $address) {
            $this->get($address)->assertNotFound();
        }

        $this->post("/espace/annees/{$year->id}/cloture")->assertNotFound();
        $this->put("/espace/preinscriptions/{$application->id}", ['status' => 'accepted'])->assertNotFound();
        $this->post("/espace/equipe/{$outsider->id}/blocage", ['active' => 0])->assertNotFound();
        $this->post('/espace/cours', ['subject_id' => $course->subject_id, 'student_group_id' => $course->student_group_id])->assertSessionHasErrors(['subject_id', 'student_group_id']);
        $this->get('/espace/etudiants')->assertDontSee('TRAORE');
        $this->get('/espace/preinscriptions')->assertDontSee('BAMBA');
        $this->assertTrue($outsider->fresh()->is_active);
    }
}
