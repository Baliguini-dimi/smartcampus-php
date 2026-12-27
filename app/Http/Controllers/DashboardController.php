<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Enrolment;
use App\Models\Level;
use App\Models\School;
use App\Models\StudentGroup;
use App\Services\Dashboard\DashboardService;
use App\Support\CurrentSchool;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** One entrance for everybody, one screen per role. */
    public function __invoke(Request $request, CurrentSchool $current, DashboardService $dashboard)
    {
        $user = $request->user();

        if ($user->role->isPlatform()) {
            return redirect()->route('platform.schools.index');
        }

        abort_unless($user->school?->is_active, 403, 'Ce compte n’est rattaché à aucune école ouverte.');
        $current->set($user->school);
        view()->share('school', $user->school);

        return view('dashboard.index', [
            'user' => $user,
            'steps' => $user->role === Role::Director ? $this->firstSteps($user->school) : [],
        ] + $dashboard->for($user));
    }

    /**
     * What a new school must fill in, in order. Empty once everything is done.
     *
     * @return list<array{label:string, route:string, done:bool}>
     */
    private function firstSteps(School $school): array
    {
        $steps = [
            ['label' => 'Compléter l’adresse et le téléphone de l’école', 'route' => 'school.edit', 'done' => $school->address && $school->phone],
            ['label' => 'Ouvrir l’année scolaire', 'route' => 'years.index', 'done' => AcademicYear::where('is_current', true)->exists()],
            ['label' => 'Créer les filières et leurs niveaux', 'route' => 'programs.index', 'done' => Level::exists()],
            ['label' => 'Créer les groupes de l’année', 'route' => 'years.index', 'done' => StudentGroup::exists()],
            ['label' => 'Ajouter l’équipe', 'route' => 'team.index', 'done' => $school->users()->whereNotIn('role', [Role::Director, Role::Student, Role::Guardian])->exists()],
            ['label' => 'Inscrire les étudiants', 'route' => 'students.index', 'done' => Enrolment::exists()],
        ];

        return in_array(false, array_map(fn (array $step) => (bool) $step['done'], $steps), true) ? $steps : [];
    }
}
