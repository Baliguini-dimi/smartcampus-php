<?php

namespace App\Http\Controllers\Schooling;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Level;
use App\Models\Semester;
use App\Models\StudentGroup;
use App\Services\Schooling\AcademicYearService;
use App\Support\InSchool;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicYearController extends Controller
{
    public function __construct(private AcademicYearService $years) {}

    public function index()
    {
        return view('schooling.years.index', ['years' => AcademicYear::orderByDesc('starts_on')->paginate(15)]);
    }

    public function show(AcademicYear $year)
    {
        return view('schooling.years.show', [
            'year' => $year->load(['semesters' => fn ($query) => $query->orderBy('number'), 'groups.level.program']),
            'levels' => Level::with('program')->get()->sortBy(['program.name', 'position'])
                ->mapWithKeys(fn (Level $level) => [$level->id => "{$level->program->name}, {$level->name}"]),
        ]);
    }

    public function store(Request $request)
    {
        $year = $this->years->create($request->validate([
            'label' => ['required', 'string', 'max:20', InSchool::unique('academic_years', 'label')],
            'starts_on' => 'required|date',
            'ends_on' => 'required|date|after:starts_on',
        ]));

        return redirect()->route('years.show', $year)->with('success', 'Année créée avec ses deux semestres.');
    }

    public function semester(Request $request, Semester $semester)
    {
        $this->years->updateSemester($semester->load('academicYear'), $request->validate([
            'starts_on' => 'required|date',
            'ends_on' => 'required|date|after:starts_on',
        ]));

        return back()->with('success', 'Semestre enregistré.');
    }

    public function current(AcademicYear $year)
    {
        $this->years->makeCurrent($year);

        return back()->with('success', "{$year->label} est l’année courante.");
    }

    public function close(AcademicYear $year)
    {
        $this->years->close($year);

        return back()->with('success', 'Année clôturée.');
    }

    public function storeGroup(Request $request, AcademicYear $year)
    {
        $year->assertOpen();
        $data = $request->validate([
            'level_id' => ['required', InSchool::exists('levels')],
            'name' => ['required', 'string', 'max:60', InSchool::unique('student_groups', 'name')
                ->where('academic_year_id', $year->id)->where('level_id', (int) $request->input('level_id'))],
            'capacity' => 'required|integer|min:1|max:1000',
        ]);
        $year->groups()->create($data);

        return back()->with('success', 'Groupe créé.');
    }

    public function updateGroup(Request $request, StudentGroup $group)
    {
        $group->load('academicYear')->academicYear->assertOpen();
        $group->update($request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('student_groups', 'name')->ignore($group->id)
                ->where('school_id', $group->school_id)->where('academic_year_id', $group->academic_year_id)->where('level_id', $group->level_id)],
            'capacity' => 'required|integer|min:1|max:1000',
        ]));

        return back()->with('success', 'Groupe enregistré.');
    }
}
