<?php

namespace Tests\Feature\Dashboard;

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\StudentGuardian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    public function test_every_role_has_its_screen(): void
    {
        $school = $this->createSchool();

        foreach ([
            [Role::Director, 'Encaissements par mois'], [Role::Registrar, 'Inscrits par filière'], [Role::ProgramHead, 'Étudiants de mes filières'],
            [Role::Accountant, 'Ma caisse'], [Role::Teacher, 'À faire'],
        ] as [$role, $text]) {
            $this->createStudent($school);
            $this->enter($this->createMember($school, $role))->get(route('dashboard'))->assertOk()->assertSee($text);
        }
    }

    public function test_money_is_shown_only_to_those_who_may_see_it(): void
    {
        $school = $this->createSchool();

        foreach ([Role::Registrar, Role::ProgramHead, Role::Teacher] as $role) {
            $this->enter($this->createMember($school, $role))->get(route('dashboard'))->assertOk()->assertDontSee('F CFA');
        }
    }

    public function test_a_parent_sees_only_the_children_who_agreed(): void
    {
        $school = $this->createSchool();
        $parent = $this->createMember($school, Role::Guardian);
        [$open, $closed] = [$this->createStudent($school, 'Ouvert'), $this->createStudent($school, 'Ferme')];
        $this->inSchool($school, function () use ($parent, $open, $closed) {
            StudentGuardian::create(['student_id' => $open->id, 'user_id' => $parent->id, 'relation' => 'Parent', 'granted_at' => now()]);
            StudentGuardian::create(['student_id' => $closed->id, 'user_id' => $parent->id, 'relation' => 'Parent']);
        });

        $this->enter($parent)->get(route('dashboard'))->assertOk()->assertSee('OUVERT')->assertDontSee('FERME');
    }

    public function test_the_figures_of_another_school_never_appear(): void
    {
        $mine = $this->createSchool('Mienne');
        $other = $this->createSchool('Autre');
        $this->createStudent($mine);
        $this->createStudent($other);
        $this->createStudent($other);
        $this->inSchool($other, fn () => Announcement::create(['title' => 'Note interne', 'body' => 'x', 'audience' => 'everyone', 'published_at' => now()->subDay()]));

        $response = $this->enter($this->createMember($mine, Role::Director))->get(route('dashboard'))->assertOk()->assertDontSee('Note interne');
        $this->assertSame('1', $response->viewData('figures')[0]['value']);
    }

    public function test_a_student_without_a_file_is_told(): void
    {
        $school = $this->createSchool();
        $this->enter($this->createMember($school, Role::Student))->get(route('dashboard'))->assertOk()->assertSee('Dossier introuvable');
    }
}
