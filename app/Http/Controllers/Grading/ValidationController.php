<?php

namespace App\Http\Controllers\Grading;

use App\Enums\AssessmentStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\GradeChange;
use App\Models\Student;
use App\Services\Grading\AssessmentService;
use App\Services\Grading\GradingAccess;
use App\Services\Grading\Mark;
use App\Support\InSchool;
use App\Support\Score;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class ValidationController extends Controller
{
    public function __construct(private AssessmentService $assessments, private GradingAccess $access) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $filter = AssessmentStatus::tryFrom((string) $request->query('etat')) ?? AssessmentStatus::Submitted;
        $filter = $filter === AssessmentStatus::Draft ? AssessmentStatus::Submitted : $filter;

        $assessments = Assessment::where('status', $filter)
            ->when($user->role !== Role::Director, fn ($query) => $query
                ->whereHas('course.subject.unit.level.program', fn ($program) => $program->where('head_id', $user->id)))
            ->with('course.subject', 'course.group', 'course.teacher')
            ->latest('submitted_at')->paginate(25)->withQueryString();

        return view('grading.validation.index', compact('assessments', 'filter'));
    }

    public function show(Request $request, Assessment $assessment)
    {
        $assessment->load('course.subject.unit.level.program', 'course.group', 'course.teacher', 'course.semester.academicYear', 'submitter', 'validator');
        abort_unless($this->access->isInScope($assessment->course, $request->user()), 403);
        abort_if($assessment->status === AssessmentStatus::Draft, 403, 'Ces notes ne sont pas encore envoyées.');

        $grades = $assessment->grades()->get()->keyBy('student_id');
        $students = $this->assessments->roster($assessment);

        return view('grading.validation.show', [
            'assessment' => $assessment,
            'students' => $students,
            'grades' => $grades,
            'summary' => $this->summary($students, $grades),
            'changes' => GradeChange::whereIn('grade_id', $grades->pluck('id'))->with('user', 'grade.student')->latest('id')->get(),
            'canAct' => $this->access->isOpen($assessment->course->semester) && $this->access->isIndependent($assessment, $request->user()),
        ]);
    }

    /** @return array<string, string> what a person checks before reading every line */
    private function summary(Collection $students, Collection $grades): array
    {
        $grades = $grades->whereIn('student_id', $students->pluck('id'));
        $scores = $grades->reject(fn ($grade) => $grade->is_absent)->pluck('score')->filter(fn ($score) => $score !== null);

        return [
            'Moyenne des présents' => Score::format(Score::average($scores->map(fn ($score) => [$score, 1]))),
            'Note la plus basse' => Score::format($scores->min()),
            'Note la plus haute' => Score::format($scores->max()),
            'Absents' => (string) $grades->where('is_absent', true)->count(),
            'Sans note' => (string) ($students->count() - $grades->filter(fn ($grade) => $grade->is_absent || $grade->score !== null)->count()),
        ];
    }

    public function approve(Request $request, Assessment $assessment)
    {
        $this->assessments->validate($assessment, $request->user());

        return redirect()->route('validation.show', $assessment)->with('success', 'Notes validées. Vous pouvez les publier.');
    }

    public function publish(Request $request, Assessment $assessment)
    {
        $this->assessments->publish($assessment, $request->user());

        return redirect()->route('validation.show', $assessment)->with('success', 'Notes publiées : les étudiants peuvent les lire.');
    }

    public function sendBack(Request $request, Assessment $assessment)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], attributes: ['reason' => 'motif']);
        $this->assessments->sendBack($assessment, $data['reason'], $request->user());

        return redirect()->route('validation.index')->with('success', 'Notes renvoyées à l’enseignant.');
    }

    public function correct(Request $request, Assessment $assessment)
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', InSchool::exists('students')],
            'value' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable', Rule::in(Mark::STATUSES)],
            'reason' => ['required', 'string', 'max:255'],
        ], attributes: ['reason' => 'motif']);

        $this->assessments->correct($assessment, Student::findOrFail($data['student_id']), $data['value'] ?? null, $data['status'] ?? null, $data['reason'], $request->user());

        return redirect()->route('validation.show', $assessment)->with('success', 'Note corrigée. L’ancienne valeur est conservée dans l’historique.');
    }
}
