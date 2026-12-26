<?php

namespace App\Http\Controllers\Schooling;

use App\Enums\Cycle;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Level;
use App\Models\Program;
use App\Models\Subject;
use App\Models\TeachingUnit;
use App\Support\CurrentSchool;
use App\Support\InSchool;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Levels of a program, then the units, subjects and teachers of a level. */
class CurriculumController extends Controller
{
    public const CATEGORIES = ['major' => 'Majeure', 'minor' => 'Mineure', 'free' => 'Libre'];

    public function show(Request $request, Level $level, CurrentSchool $current)
    {
        $level->load(['program', 'units' => fn ($query) => $query->orderBy('semester_number')->orderBy('code'), 'units.subjects']);
        abort_unless(Program::visibleTo($request->user())->whereKey($level->program_id)->exists(), 403);

        $year = AcademicYear::current();
        $groups = $year ? $level->groups()->where('academic_year_id', $year->id)->orderBy('name')->get() : collect();

        return view('schooling.programs.level', [
            'level' => $level,
            'year' => $year,
            'groups' => $groups,
            'categories' => self::CATEGORIES,
            // BTS has no credits: the LMD warning does not apply.
            'warnings' => $level->program->cycle === Cycle::Bts ? [] : $level->units->groupBy('semester_number')
                ->map(fn ($units) => (int) $units->sum('credits'))->filter(fn (int $credits) => $credits !== 30)->all(),
            'teachers' => $current->get()->users()->whereIn('role', [Role::Teacher, Role::ProgramHead])
                ->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'courses' => Course::with('teacher')->whereIn('student_group_id', $groups->pluck('id'))->get()
                ->keyBy(fn (Course $course) => "{$course->subject_id}-{$course->student_group_id}"),
        ]);
    }

    public function storeLevel(Request $request, Program $program)
    {
        $program->levels()->create($request->validate($this->levelRules($program)));

        return back()->with('success', 'Niveau ajouté.');
    }

    public function updateLevel(Request $request, Level $level)
    {
        $level->load('program');
        $level->update($request->validate($this->levelRules($level->program, $level)));

        return back()->with('success', 'Niveau enregistré. Les inscriptions déjà faites gardent leurs échéances.');
    }

    public function storeUnit(Request $request, Level $level)
    {
        $level->units()->create($request->validate($this->unitRules($level)));

        return back()->with('success', 'UE ajoutée.');
    }

    public function updateUnit(Request $request, TeachingUnit $unit)
    {
        $unit->load('level');
        $unit->update($request->validate($this->unitRules($unit->level, $unit)));

        return back()->with('success', 'UE enregistrée.');
    }

    public function storeSubject(Request $request, TeachingUnit $unit)
    {
        $unit->subjects()->create($request->validate($this->subjectRules($unit)));

        return back()->with('success', 'Matière ajoutée.');
    }

    public function updateSubject(Request $request, Subject $subject)
    {
        $subject->load('unit');
        $subject->update($request->validate($this->subjectRules($subject->unit, $subject)));

        return back()->with('success', 'Matière enregistrée.');
    }

    private function levelRules(Program $program, ?Level $level = null): array
    {
        $unique = InSchool::unique('levels', 'position')->where('program_id', $program->id);

        return [
            'name' => 'required|string|max:60',
            'position' => ['required', 'integer', 'min:1', 'max:10', $level ? $unique->ignore($level->id) : $unique],
            'annual_fee' => 'required|integer|min:0|max:100000000',
            'assigned_fee' => 'required|integer|min:0|max:100000000',
            'instalments' => 'required|integer|min:1|max:12',
        ];
    }

    private function unitRules(Level $level, ?TeachingUnit $unit = null): array
    {
        $unique = InSchool::unique('teaching_units', 'code')->where('level_id', $level->id);

        return [
            'semester_number' => 'required|integer|min:1|max:2',
            'code' => ['required', 'string', 'max:20', $unit ? $unique->ignore($unit->id) : $unique],
            'name' => 'required|string|max:255',
            'credits' => 'required|integer|min:0|max:30',
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
        ];
    }

    private function subjectRules(TeachingUnit $unit, ?Subject $subject = null): array
    {
        $unique = InSchool::unique('subjects', 'code')->where('teaching_unit_id', $unit->id);

        return [
            'code' => ['required', 'string', 'max:20', $subject ? $unique->ignore($subject->id) : $unique],
            'name' => 'required|string|max:255',
            'coefficient' => 'required|integer|min:1|max:20',
            'hours' => 'required|integer|min:0|max:1000',
        ];
    }
}
