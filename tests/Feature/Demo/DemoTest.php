<?php

namespace Tests\Feature\Demo;

use App\Enums\Role;
use App\Models\ClassSession;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    public function test_a_button_opens_an_account_only_in_the_demo(): void
    {
        $school = $this->createSchool();
        $teacher = $this->createMember($school, Role::Teacher, ['email' => 'teacher@example.test']);

        $this->post(route('demo.login', 'teacher'))->assertNotFound();
        $this->assertGuest();

        config(['app.demo' => true]);
        $this->post(route('demo.login', 'teacher'))->assertRedirect();
        $this->assertAuthenticatedAs($teacher);
    }

    public function test_the_platform_never_opens_without_a_password(): void
    {
        config(['app.demo' => true]);
        $this->createMember($this->createSchool(), Role::Teacher, ['email' => 'platform_admin@example.test']);

        $this->post(route('demo.login', 'platform_admin'));
        $this->assertGuest();
    }

    public function test_the_demo_refuses_what_would_break_it_for_others(): void
    {
        $school = $this->createSchool();
        $director = $this->createMember($school, Role::Director);
        config(['app.demo' => true]);

        $this->enter($director)->from(route('dashboard'))->put(route('school.update'), ['name' => 'Autre nom'])->assertSessionHasErrors('demo');
        $this->assertSame('École Test', $school->fresh()->name);
    }

    public function test_a_page_announces_the_form_the_demo_refuses(): void
    {
        $this->enter($this->createMember($this->createSchool(), Role::Registrar));
        $this->get(route('students.create'))->assertOk()->assertDontSee('n’enregistre rien');

        config(['app.demo' => true]);
        $this->get(route('students.create'))->assertOk()->assertSee('n’enregistre rien');
    }

    public function test_dates_move_by_whole_weeks_and_only_in_the_demo(): void
    {
        $this->needsSqlite();
        $school = $this->createSchool();
        $school->update(['subscription_expires_on' => today()->addDays(30), 'trial_ends_on' => today()->addDays(30)]);
        $year = fn () => DB::table('academic_years')->value('starts_on');
        $before = Carbon::parse($year());
        $this->travel(5)->weeks();

        $this->artisan('demo:refresh')->assertFailed();
        $this->assertTrue($before->isSameDay($year()));

        config(['app.demo' => true]);
        $this->artisan('demo:refresh')->assertSuccessful();
        $moved = $before->diffInDays($year());
        $this->assertGreaterThan(0, $moved);
        $this->assertSame(0, (int) $moved % 7);

        $this->assertTrue($school->fresh()->isOnTrial() && $school->fresh()->subscription_expires_on->isFuture());

        $after = $year();
        $this->artisan('demo:refresh')->assertSuccessful();
        $this->assertSame($after, $year());
    }

    public function test_weekly_lessons_do_not_collide_while_moving(): void
    {
        $this->needsSqlite();
        $school = $this->createSchool();
        $this->inSchool($school, function () {
            $course = Course::firstOrFail();

            foreach (range(0, 8) as $week) {
                ClassSession::create(['course_id' => $course->id, 'held_on' => today()->subWeeks($week), 'starts_at' => '08:00', 'ends_at' => '10:00']);
            }
        });
        config(['app.demo' => true]);
        $this->travel(5)->weeks();

        $this->artisan('demo:refresh')->assertSuccessful();
        $this->assertSame(9, DB::table('class_sessions')->distinct()->count('held_on'));
    }

    /** The dates of a real school must never move, even if someone turns the demo mode on by mistake. */
    public function test_dates_never_move_on_the_engine_of_a_real_school(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->markTestSkipped('Runs on MySQL only.');
        }

        $this->createSchool();
        $before = DB::table('academic_years')->value('starts_on');
        config(['app.demo' => true]);
        $this->travel(5)->weeks();

        $this->artisan('demo:refresh')->assertFailed();
        $this->assertSame($before, DB::table('academic_years')->value('starts_on'));
    }

    private function needsSqlite(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('demo:refresh only works on the SQLite demo.');
        }
    }

    public function test_errors_are_written_in_french(): void
    {
        $school = $this->createSchool();
        $this->enter($this->createMember($school, Role::Registrar))->post(route('threads.store'), [])
            ->assertSessionHasErrors(['subject' => 'Le champ « objet » est à remplir.']);
    }
}
