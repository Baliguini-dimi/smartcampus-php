<?php

namespace Tests\Feature\Schooling;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Level;
use App\Models\TeachingUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    public function test_only_one_year_is_current(): void
    {
        $school = $this->createSchool();
        $this->enter($this->createMember($school, Role::Registrar));

        $this->post('/espace/annees', ['label' => '2027-2028', 'starts_on' => '2027-10-01', 'ends_on' => '2028-07-31'])->assertSessionHasNoErrors();
        $next = $this->inSchool($school, fn () => AcademicYear::where('label', '2027-2028')->first());
        $this->post("/espace/annees/{$next->id}/courante")->assertSessionHasNoErrors();

        $this->inSchool($school, function () use ($next) {
            $this->assertSame([$next->id], AcademicYear::where('is_current', true)->pluck('id')->all());
            $this->assertSame(2, $next->semesters()->count());
        });
    }

    public function test_credits_other_than_thirty_warn_without_blocking(): void
    {
        $school = $this->createSchool();
        $this->enter($this->createMember($school, Role::Registrar));
        $level = $this->inSchool($school, fn () => Level::first());

        $this->get("/espace/niveaux/{$level->id}")->assertDontSee('au lieu de 30');
        $this->post("/espace/niveaux/{$level->id}/ue", ['semester_number' => 1, 'code' => 'UE-X', 'name' => 'Anglais', 'credits' => 2, 'category' => 'minor'])->assertSessionHasNoErrors();
        $this->get("/espace/niveaux/{$level->id}")->assertSee('32 crédits au lieu de 30');

        $this->inSchool($school, fn () => $level->program()->update(['cycle' => 'bts']));
        $this->get("/espace/niveaux/{$level->id}")->assertDontSee('au lieu de 30');
        $this->inSchool($school, fn () => $this->assertSame(3, TeachingUnit::count()));
    }

    public function test_the_direction_manages_the_team_but_keeps_one_director(): void
    {
        $school = $this->createSchool();
        $director = $this->createMember($school, Role::Director);
        $this->enter($director);

        $this->post('/espace/equipe', ['name' => 'Nouveau Membre', 'email' => 'membre@example.test', 'role' => 'teacher'])->assertSessionHas('credentials');
        $member = $school->users()->where('email', 'membre@example.test')->first();
        $this->get('/espace/equipe')->assertOk()->assertSee('Nouveau Membre');
        $this->post('/espace/equipe', ['name' => 'X', 'email' => 'x@example.test', 'role' => 'platform_admin'])->assertSessionHasErrors('role');

        $this->post("/espace/equipe/{$director->id}/blocage", ['active' => 0])->assertSessionHasErrors('member');
        $this->put("/espace/equipe/{$director->id}", ['name' => 'D', 'email' => $director->email, 'role' => 'teacher'])->assertSessionHasErrors('member');
        $this->assertSame(Role::Director, $director->fresh()->role);

        $this->post("/espace/equipe/{$member->id}/blocage", ['active' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($member->fresh()->is_active);
        $this->assertTrue(ActivityLog::where('action', 'team.block')->exists());

        $student = $this->createMember($school, Role::Student);
        $this->get("/espace/equipe/{$student->id}")->assertNotFound();
    }

    public function test_school_colours_must_stay_readable_and_rules_are_bounded(): void
    {
        $school = $this->createSchool();
        $this->enter($this->createMember($school, Role::Director));
        $form = ['name' => 'École Test', 'short_name' => 'Test', 'primary_color' => '#FFEE00', 'accent_color' => '#111111'];

        $this->put('/espace/reglages', $form)->assertSessionHasErrors(['primary_color', 'accent_color']);
        $this->put('/espace/reglages', [...$form, 'primary_color' => '#0B2B4F', 'accent_color' => '#FFB347'])->assertSessionHasNoErrors();

        $rules = [
            'pass_mark' => '10', 'floor_mark' => '0', 'compensation_floor' => '5', 'compensate_units' => 1, 'resit_keeps' => 'last',
            'continuous_weight' => 50, 'exam_weight' => 60, 'absence_alert_hours' => 12, 'retention_years' => 10,
            'mentions' => [['from' => '10', 'label' => 'Passable'], ['from' => '16', 'label' => 'Très bien']],
        ];
        $this->put('/espace/reglages/calcul', $rules)->assertSessionHasErrors('exam_weight');
        $this->put('/espace/reglages/calcul', [...$rules, 'continuous_weight' => 40, 'pass_mark' => '25'])->assertSessionHasErrors('pass_mark');
        $this->put('/espace/reglages/calcul', [...$rules, 'continuous_weight' => 40])->assertSessionHasNoErrors();

        $saved = $school->fresh()->rules();
        $this->assertSame([1000, 'last', 12], [$saved['pass_mark'], $saved['resit_keeps'], $saved['absence_alert_hours']]);
        $this->assertSame([[1600, 'Très bien'], [1000, 'Passable']], $saved['mentions']);
    }

    public function test_the_log_shows_only_the_school_entries(): void
    {
        [$one, $two] = [$this->createSchool('Une'), $this->createSchool('Deux')];
        ActivityLog::record('test.one', 'Action de la première', $one->id);
        ActivityLog::record('test.two', 'Action de la seconde', $two->id);

        $this->enter($this->createMember($one, Role::Director))->get('/espace/journal')
            ->assertOk()->assertSee('Action de la première')->assertDontSee('Action de la seconde');
    }
}
