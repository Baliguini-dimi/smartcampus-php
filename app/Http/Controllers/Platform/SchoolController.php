<?php

namespace App\Http\Controllers\Platform;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Enrolment;
use App\Models\Program;
use App\Models\School;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The platform sees schools and figures, never a grade, a payment or a student file. */
class SchoolController extends Controller
{
    public function index(Request $request)
    {
        return view('platform.schools', [
            'schools' => School::withCount('users')->orderBy('name')->paginate(25),
            'canManage' => $request->user()->hasPermission(Permission::ManagePlatform),
        ]);
    }

    public function show(Request $request, School $school, CurrentSchool $current)
    {
        ActivityLog::record('platform.viewed', 'Fiche de l’école consultée par la plateforme', $school->id);

        return view('platform.school', [
            'record' => $school,
            'canManage' => $request->user()->hasPermission(Permission::ManagePlatform),
            'figures' => $current->during($school, fn () => [
                'Filières' => Program::count(),
                'Inscriptions de l’année' => Enrolment::whereIn('academic_year_id', AcademicYear::where('is_current', true)->select('id'))->count(),
                'Comptes actifs' => $school->users()->where('is_active', true)->count(),
            ]),
            'activity' => ActivityLog::where('school_id', $school->id)->where('action', 'like', 'platform.%')->latest('id')->limit(10)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'required|string|max:30',
            'city' => 'nullable|string|max:255',
            'subscription_expires_on' => 'required|date|after:today',
            'director_name' => 'required|string|max:255',
            'director_email' => 'required|email|max:255|unique:users,email',
        ]);
        $password = Str::password(14, symbols: false);

        $school = DB::transaction(function () use ($data, $password) {
            $base = Str::slug($data['name']) ?: 'ecole';
            $school = School::create([
                ...collect($data)->only('name', 'short_name', 'city', 'subscription_expires_on'),
                'slug' => School::where('slug', $base)->exists() ? $base.'-'.Str::lower(Str::random(5)) : $base,
            ]);
            $director = new User(['name' => $data['director_name'], 'email' => $data['director_email'], 'password' => $password]);
            $director->forceFill(['role' => Role::Director, 'school_id' => $school->id])->save();
            ActivityLog::record('platform.created', "École créée : {$school->name}", $school->id);

            return $school;
        });

        return redirect()->route('platform.schools.show', $school)->with('password', $password)->with('success', 'École créée.');
    }

    public function update(Request $request, School $school)
    {
        $school->update($data = [
            ...$request->validate(['subscription_expires_on' => 'required|date']),
            'is_active' => $request->boolean('is_active'),
        ]);
        ActivityLog::record('platform.updated', sprintf('Abonnement jusqu’au %s, école %s',
            $school->subscription_expires_on->format('d/m/Y'), $data['is_active'] ? 'ouverte' : 'fermée'), $school->id);

        return back()->with('success', 'École mise à jour.');
    }
}
