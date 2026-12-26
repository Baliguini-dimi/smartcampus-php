<?php

namespace Tests\Feature\Schooling;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Course;
use App\Models\Level;
use App\Models\Program;
use App\Models\Room;
use App\Models\StudentGroup;
use App\Models\Thread;
use App\Services\Schooling\AttendanceService;
use App\Services\Schooling\MessagingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

/** Several records of everything: a forgotten eager load only fails from the second row. */
class FilledScreensTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    public function test_screens_with_several_records_render(): void
    {
        $school = $this->createSchool();
        $director = $this->createMember($school, Role::Director);
        $teacher = $this->createMember($school, Role::Teacher);
        $registrar = $this->createMember($school, Role::Registrar);
        $account = $this->createMember($school, Role::Student);
        $students = [$this->createStudent($school, 'Un', $account), $this->createStudent($school, 'Deux')];
        $parents = [$this->createMember($school, Role::Guardian), $this->createMember($school, Role::Guardian)];

        [$courses, $level, $program, $year] = $this->inSchool($school, function () use ($school, $teacher, $registrar, $students, $parents) {
            $school->update(['settings' => ['absence_alert_hours' => 1]]);
            Program::create(['name' => 'Gestion', 'code' => 'GES', 'cycle' => 'bts'])->levels()->create(['name' => 'BTS 1', 'position' => 1]);
            StudentGroup::first()->replicate()->fill(['name' => 'L1 B'])->save();
            $room = Room::create(['name' => 'A1', 'capacity' => 40]);

            foreach ($parents as $parent) {
                $students[0]->guardians()->create(['user_id' => $parent->id, 'granted_at' => now()]);
            }

            $courses = Course::orderBy('id')->get();

            foreach ($courses as $index => $course) {
                $course->update(['teacher_id' => $teacher->id]);
                $course->slots()->create(['room_id' => $room->id, 'weekday' => today()->dayOfWeekIso, 'starts_at' => (8 + 3 * $index < 10 ? '0' : '').(8 + 3 * $index).':00', 'ends_at' => (10 + 3 * $index).':00', 'kind' => 'CM']);
                app(AttendanceService::class)->call($teacher, $course, today()->toDateString(), '1'.$index.':00', '1'.$index.':45', [$students[0]->id => 'absent', $students[1]->id => 'absent']);
            }

            foreach (['P-1', 'P-2'] as $reference) {
                Application::create(['program_id' => Program::first()->id, 'reference' => $reference, 'last_name' => 'Bamba', 'first_names' => 'Ali', 'phone' => '+22500000000', 'status' => 'received']);
            }

            app(MessagingService::class)->open($registrar, $teacher, 'Premier', 'Bonjour');
            app(MessagingService::class)->open($teacher, $registrar, 'Second', 'Bonjour');

            return [$courses, Level::first(), Program::first(), AcademicYear::first()];
        });

        $this->enter($director);

        foreach ([
            "/espace/annees/{$year->id}", '/espace/filieres', "/espace/filieres/{$program->id}", "/espace/niveaux/{$level->id}",
            '/espace/etudiants', "/espace/etudiants/{$students[0]->id}", '/espace/preinscriptions', '/espace/emploi-du-temps/creer',
            '/espace/emploi-du-temps', '/espace/absences', '/espace/equipe', '/espace/journal',
        ] as $address) {
            $this->get($address)->assertOk();
        }

        $this->get("/espace/etudiants/{$students[0]->id}/export")->assertOk()->streamedContent();

        foreach ([$teacher, $registrar, $account, $parents[0]] as $person) {
            $this->flushSession();
            $this->enter($person)->get('/espace/emploi-du-temps')->assertOk()->assertSee('Algorithmique');
            $this->get('/espace/annonces')->assertOk();
            $this->get('/espace/messages')->assertOk();
        }

        $this->flushSession();
        $this->enter($teacher)->get('/espace/appel')->assertOk()->assertSee('Appel à faire');
        $this->get("/espace/appel/{$courses[0]->id}?date=".today()->toDateString().'&starts_at=10:00&ends_at=10:45')->assertOk()->assertSee('corrigent');
        $thread = $this->inSchool($school, fn () => Thread::first());
        $this->get("/espace/messages/{$thread->id}")->assertOk();
    }
}
