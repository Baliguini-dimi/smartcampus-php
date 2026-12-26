<?php

namespace Tests\Feature\Schooling;

use App\Enums\Role;
use App\Models\Absence;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Room;
use App\Models\StudentGroup;
use App\Models\TimetableSlot;
use App\Services\Schooling\AttendanceService;
use App\Services\Schooling\TimetableService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class TimetableAttendanceTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    /** Two courses of the same group, a teacher each, two rooms. */
    private function setting(string $name = 'École Test'): array
    {
        $school = $this->createSchool($name);
        $teacher = $this->createMember($school, Role::Teacher);
        $other = $this->createMember($school, Role::Teacher);
        [$first, $second, $room, $spare] = $this->inSchool($school, function () use ($teacher, $other) {
            [$first, $second] = Course::orderBy('id')->get()->all();
            $first->update(['teacher_id' => $teacher->id]);
            $second->update(['teacher_id' => $other->id]);

            return [$first, $second, Room::create(['name' => 'A1', 'capacity' => 40]), Room::create(['name' => 'B2', 'capacity' => 1])];
        });

        return compact('school', 'teacher', 'other', 'first', 'second', 'room', 'spare');
    }

    private function slot(array $data): array
    {
        return ['weekday' => today()->dayOfWeekIso, 'starts_at' => '08:00', 'ends_at' => '10:00', 'kind' => 'CM', ...$data];
    }

    public function test_clashes_of_room_teacher_group_and_capacity_are_refused(): void
    {
        ['school' => $school, 'first' => $first, 'second' => $second, 'room' => $room, 'spare' => $spare, 'teacher' => $teacher] = $this->setting();
        $this->createStudent($school, 'Un');
        $this->createStudent($school, 'Deux');
        $this->enter($this->createMember($school, Role::Registrar));

        $this->post('/espace/emploi-du-temps', $this->slot(['course_id' => $first->id, 'room_id' => $spare->id]))->assertSessionHasErrors('room_id');
        $this->post('/espace/emploi-du-temps', $this->slot(['course_id' => $first->id, 'room_id' => $room->id]))->assertSessionHasNoErrors();
        $this->post('/espace/emploi-du-temps', $this->slot(['course_id' => $second->id, 'room_id' => $room->id, 'starts_at' => '09:00', 'ends_at' => '11:00']))
            ->assertSessionHasErrors(['room_id', 'group']);
        // Back to back is not a clash.
        $this->post('/espace/emploi-du-temps', $this->slot(['course_id' => $second->id, 'room_id' => $room->id, 'starts_at' => '10:00', 'ends_at' => '12:00']))
            ->assertSessionHasNoErrors();

        // Giving the second subject to the first teacher is fine only while the hours differ.
        $group = $this->inSchool($school, fn () => StudentGroup::first());
        $this->inSchool($school, fn () => TimetableSlot::where('course_id', $second->id)->update(['starts_at' => '08:00', 'ends_at' => '10:00']));
        $subject = $this->inSchool($school, fn () => $second->subject()->first());
        $this->post('/espace/cours', ['subject_id' => $subject->id, 'student_group_id' => $group->id, 'teacher_id' => $teacher->id])->assertSessionHasErrors('teacher_id');
    }

    public function test_one_off_changes_appear_in_the_sessions_of_a_period(): void
    {
        ['school' => $school, 'first' => $first, 'room' => $room, 'teacher' => $teacher] = $this->setting();
        $this->enter($this->createMember($school, Role::Registrar));
        $this->post('/espace/emploi-du-temps', $this->slot(['course_id' => $first->id, 'room_id' => $room->id]));
        $slot = $this->inSchool($school, fn () => TimetableSlot::first());
        $sessions = fn () => $this->inSchool($school, fn () => app(TimetableService::class)->sessions(today(), today()->addDays(13), $teacher));

        $this->assertCount(2, $sessions());

        $this->post('/espace/emploi-du-temps/changement', ['slot_id' => $slot->id, 'original_date' => today()->toDateString(), 'is_cancelled' => 1])->assertSessionHasNoErrors();
        $this->post('/espace/emploi-du-temps/changement', [
            'slot_id' => $slot->id, 'original_date' => today()->addWeek()->toDateString(), 'new_date' => today()->addDays(8)->toDateString(), 'starts_at' => '14:00', 'ends_at' => '16:00',
        ])->assertSessionHasNoErrors();

        $this->assertSame(['cancelled', 'moved'], $sessions()->pluck('status')->all());
        $this->assertSame(today()->addDays(8)->toDateString(), $sessions()[1]->date->toDateString());
        $this->assertSame('14:00', $sessions()[1]->startsAt);
        $this->get('/espace/emploi-du-temps?view=teacher-'.$teacher->id)->assertOk()->assertSee('Cours annulé');
    }

    public function test_each_person_sees_his_own_timetable_and_another_school_stays_closed(): void
    {
        ['school' => $school, 'first' => $first, 'teacher' => $teacher, 'other' => $other] = $this->setting('Une');
        $foreign = $this->setting('Deux');
        $account = $this->createMember($school, Role::Student);
        $this->createStudent($school, 'Kouassi', $account);
        $this->enter($this->createMember($school, Role::Registrar));
        $this->post('/espace/emploi-du-temps', $this->slot(['course_id' => $first->id]))->assertSessionHasNoErrors();
        $slot = $this->inSchool($school, fn () => TimetableSlot::first());

        $this->enter($teacher)->get('/espace/emploi-du-temps')->assertSee('Algorithmique');
        $this->enter($account)->get('/espace/emploi-du-temps')->assertSee('Algorithmique');
        $this->enter($other)->get('/espace/emploi-du-temps?view=teacher-'.$teacher->id)->assertOk()->assertDontSee('Algorithmique');
        $this->enter($teacher)->post('/espace/emploi-du-temps/changement', ['slot_id' => $slot->id])->assertForbidden();

        $this->enter($this->createMember($foreign['school'], Role::Director));
        $this->get('/espace/emploi-du-temps?view=teacher-'.$teacher->id)->assertDontSee('Algorithmique');
        $this->delete("/espace/emploi-du-temps/{$slot->id}")->assertNotFound();
        $this->post('/espace/emploi-du-temps/changement', ['slot_id' => $slot->id, 'original_date' => today()->toDateString()])->assertSessionHasErrors('slot_id');
    }

    public function test_a_roll_call_is_saved_then_corrected(): void
    {
        ['school' => $school, 'first' => $first, 'teacher' => $teacher, 'other' => $other] = $this->setting();
        [$absent, $late] = [$this->createStudent($school, 'Un'), $this->createStudent($school, 'Deux')];
        $call = ['course_id' => $first->id, 'held_on' => today()->toDateString(), 'starts_at' => '08:00', 'ends_at' => '10:00'];

        $this->enter($teacher)->get("/espace/appel/{$first->id}?date={$call['held_on']}&starts_at=08:00&ends_at=10:00")->assertOk()->assertSee('UN');
        $this->postJson('/espace/appel', [...$call, 'marks' => [$absent->id => 'absent', $late->id => 'late']])->assertOk();
        $this->inSchool($school, fn () => $this->assertSame([120, 15], Absence::orderBy('student_id')->pluck('minutes')->all()));

        $this->postJson('/espace/appel', [...$call, 'marks' => [$late->id => 'absent']])->assertOk();
        $this->inSchool($school, function () use ($late) {
            $this->assertSame(1, ClassSession::count());
            $this->assertSame([$late->id], Absence::pluck('student_id')->all());
        });

        $this->postJson('/espace/appel', [...$call, 'held_on' => today()->addWeek()->toDateString(), 'marks' => []])->assertStatus(422);
        $this->postJson('/espace/appel', [...$call, 'marks' => [99999 => 'absent']])->assertStatus(422);
        $this->enter($other)->postJson('/espace/appel', [...$call, 'marks' => []])->assertForbidden();
        $this->get('/espace/appel')->assertOk();
    }

    public function test_absences_are_counted_justified_and_closed_with_the_year(): void
    {
        ['school' => $school, 'first' => $first, 'teacher' => $teacher] = $this->setting();
        $student = $this->createStudent($school, 'Kouassi');
        $this->inSchool($school, function () use ($school, $first, $teacher, $student) {
            $school->update(['settings' => ['absence_alert_hours' => 2]]);
            app(AttendanceService::class)->call($teacher, $first, today()->toDateString(), '08:00', '10:00', [$student->id => 'absent']);
        });
        $absence = $this->inSchool($school, fn () => Absence::first());
        $director = $this->createMember($school, Role::Director);

        $this->enter($director)->get('/espace/absences')->assertOk()->assertSee('2,0 h');
        $this->post("/espace/absences/{$absence->id}/justification", ['justification' => 'Certificat'])->assertSessionHasNoErrors();
        $this->inSchool($school, fn () => $this->assertSame(0, app(AttendanceService::class)->totals($student)['unjustified_minutes']));

        $outsider = $this->createMember($this->createSchool('Deux'), Role::Director);
        $this->enter($outsider)->get('/espace/absences')->assertDontSee('KOUASSI');
        $this->post("/espace/absences/{$absence->id}/justification", ['justification' => 'x'])->assertNotFound();

        $this->enter($director);
        $year = $this->inSchool($school, fn () => $first->semester()->first()->academic_year_id);
        $this->post("/espace/annees/$year/cloture")->assertSessionHasNoErrors();
        $this->post("/espace/absences/{$absence->id}/justification", ['justification' => 'y'])->assertSessionHasErrors('year');
        $this->enter($teacher)->postJson('/espace/appel', [
            'course_id' => $first->id, 'held_on' => today()->toDateString(), 'starts_at' => '08:00', 'ends_at' => '10:00', 'marks' => [],
        ])->assertStatus(422);
    }
}
