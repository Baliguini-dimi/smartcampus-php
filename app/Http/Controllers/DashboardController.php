<?php

namespace App\Http\Controllers;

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

        return view('dashboard.index', ['user' => $user] + $dashboard->for($user));
    }
}
