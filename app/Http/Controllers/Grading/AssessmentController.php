<?php

namespace App\Http\Controllers\Grading;

use App\Enums\AssessmentStatus;
use App\Enums\AssessmentType;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Course;
use App\Services\Grading\AssessmentService;
use App\Services\Grading\GradingAccess;
use App\Services\Grading\Mark;
use App\Support\InSchool;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssessmentController extends Controller
{
    public function __construct(private AssessmentService $assessments, private GradingAccess $access) {}

    public function index(Request $request)
    {
        $courses = Course::where('teacher_id', $request->user()->id)
            ->whereHas('semester.academicYear', fn ($query) => $query->where('is_current', true))
            ->with(['subject', 'group', 'semester.academicYear', 'assessments' => fn ($query) => $query->withCount('grades')->orderBy('id')])
            ->orderBy('semester_id')->orderBy('id')->paginate(20);

        $selected = $courses->firstWhere('id', $request->integer('cours'));

        return view('grading.assessments.index', [
            'courses' => $courses,
            'selected' => $selected && $this->access->isOpen($selected->semester) ? $selected : null,
            'rules' => $request->user()->school->rules(),
            'types' => collect(AssessmentType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])->all(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer', InSchool::exists('courses')],
            'type' => ['required', Rule::enum(AssessmentType::class)],
            'title' => ['required', 'string', 'max:100'],
            'weight' => ['nullable', 'integer', 'between:1,100'],
            'held_on' => ['nullable', 'date'],
        ], attributes: ['title' => 'titre', 'weight' => 'poids', 'held_on' => 'date']);

        $assessment = $this->assessments->create(Course::findOrFail($data['course_id']), $data, $request->user());

        return redirect()->route('assessments.show', $assessment)->with('success', 'Évaluation créée. Vous pouvez saisir les notes.');
    }

    public function show(Request $request, Assessment $assessment)
    {
        $assessment->load('course.subject', 'course.group', 'course.semester.academicYear');
        $this->access->assertTeaches($assessment->course, $request->user());

        $students = $this->assessments->roster($assessment);
        $grades = $assessment->grades()->get()->keyBy('student_id');
        $editable = $assessment->status === AssessmentStatus::Draft && $this->access->isOpen($assessment->course->semester);
        $rows = $students->mapWithKeys(function ($student) use ($grades) {
            $grade = $grades->get($student->id);
            $value = $grade?->score === null ? '' : str_replace('.', ',', (string) ($grade->score / 100));

            return [$student->id => ['value' => $value, 'status' => Mark::status($grade)]];
        });

        return view('grading.assessments.show', [
            'assessment' => $assessment,
            'students' => $students,
            'grades' => $grades,
            'editable' => $editable,
            'page' => [
                'draftName' => "grades:{$assessment->id}:{$request->user()->id}",
                'url' => route('grades.store', $assessment),
                'version' => $this->assessments->version($assessment),
                'rows' => (object) $rows->all(),
            ],
        ]);
    }

    public function saveGrades(Request $request, Assessment $assessment)
    {
        $data = $request->validate([
            'version' => ['required', 'string', 'max:64'],
            'rows' => ['required', 'array', 'max:500'],
            'rows.*' => ['array:value,status'],
            'rows.*.value' => ['nullable', 'string', 'max:10'],
            'rows.*.status' => ['nullable', Rule::in(Mark::STATUSES)],
        ]);

        return response()->json(['version' => $this->assessments->saveGrades($assessment, $data['rows'], $data['version'], $request->user())]);
    }

    public function submit(Request $request, Assessment $assessment)
    {
        $this->assessments->submit($assessment, $request->user());

        return redirect()->route('assessments.index')->with('success', 'Notes envoyées à la validation.');
    }

    public function destroy(Request $request, Assessment $assessment)
    {
        $this->assessments->delete($assessment, $request->user());

        return redirect()->route('assessments.index')->with('success', 'Évaluation supprimée.');
    }
}
