<?php

namespace App\Http\Controllers\Schooling;

use App\Enums\EnrolmentKind;
use App\Enums\EnrolmentStatus;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Schooling\StudentRequest;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Enrolment;
use App\Models\Level;
use App\Models\Program;
use App\Models\Student;
use App\Models\StudentGroup;
use App\Services\Schooling\AttendanceService;
use App\Services\Schooling\EnrolmentService;
use App\Services\Schooling\StudentExport;
use App\Support\InSchool;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function __construct(private EnrolmentService $enrolments) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100', 'year' => 'nullable|integer', 'program' => 'nullable|integer',
            'level' => 'nullable|integer', 'group' => 'nullable|integer', 'status' => ['nullable', Rule::enum(EnrolmentStatus::class)],
        ]);
        $yearId = $filters['year'] ?? AcademicYear::current()?->id;
        $narrowed = ! empty($filters['program']) || ! empty($filters['level']) || ! empty($filters['group']) || ! empty($filters['status']);

        $students = Student::visibleTo($request->user())
            ->with(['enrolments' => fn ($query) => $query->where('academic_year_id', $yearId)->with(['level.program', 'group'])])
            ->when($filters['q'] ?? null, function ($query, $text) {
                // Every word must be found somewhere, so "awa koffi" works in any order.
                foreach (preg_split('/\s+/', trim($text)) as $word) {
                    $like = '%'.$word.'%';
                    $query->where(fn ($match) => $match->where('last_name', 'like', $like)
                        ->orWhere('first_names', 'like', $like)->orWhere('matricule', 'like', $like));
                }
            })
            ->when($narrowed || isset($filters['year']), fn ($query) => $query->whereHas('enrolments', fn ($enrolment) => $enrolment
                ->where('academic_year_id', $yearId)
                ->when($filters['program'] ?? null, fn ($inner, $id) => $inner->whereHas('level', fn ($level) => $level->where('program_id', $id)))
                ->when($filters['level'] ?? null, fn ($inner, $id) => $inner->where('level_id', $id))
                ->when($filters['group'] ?? null, fn ($inner, $id) => $inner->where('student_group_id', $id))
                ->when($filters['status'] ?? null, fn ($inner, $status) => $inner->where('status', $status))))
            ->orderBy('last_name')->orderBy('first_names')->paginate(25)->withQueryString();

        return view('schooling.students.index', [
            'students' => $students,
            'filters' => $filters,
            'years' => AcademicYear::orderByDesc('starts_on')->pluck('label', 'id'),
            'yearId' => $yearId,
            'programs' => Program::visibleTo($request->user())->orderBy('name')->pluck('name', 'id'),
            'levels' => $this->levels(),
            'groups' => $this->groups($yearId),
            'statuses' => $this->statuses(),
        ]);
    }

    public function show(Request $request, Student $student, AttendanceService $attendance)
    {
        abort_unless(Student::visibleTo($request->user())->whereKey($student->id)->exists(), 403);
        $canManage = $request->user()->hasPermission(Permission::ManageStudents);

        $student->load(['user', 'guardians.user', 'files', 'enrolments' => fn ($query) => $query->with(['academicYear', 'level.program', 'group', 'instalments'])]);

        $response = response()->view('schooling.students.show', [
            'student' => $student,
            'canManage' => $canManage,
            'absences' => $attendance->totals($student),
            'fileKinds' => StudentFileController::KINDS,
            ...($canManage ? $this->enrolmentChoices() : []),
        ]);

        // A page showing a password must never be kept on the device.
        return session()->has('credentials') ? $response->header('Cache-Control', 'no-store, private') : $response;
    }

    /** From an accepted application, what the person already typed is filled in. */
    public function create(Request $request)
    {
        $application = $request->filled('preinscription') ? Application::with('program')->findOrFail($request->integer('preinscription')) : null;

        if ($application && ! $application->canBeEnrolled()) {
            return redirect()->route('applications.index')->withErrors(['application_id' => 'Acceptez d’abord cette préinscription, ou ouvrez le dossier déjà créé.']);
        }

        return view('schooling.students.form', [
            'student' => new Student($application?->only('last_name', 'first_names', 'phone', 'email') ?? []),
            'application' => $application,
            ...$this->enrolmentChoices(),
        ]);
    }

    public function store(StudentRequest $request)
    {
        $student = $this->enrolments->register($request->identity(), $this->validatedEnrolment($request), $request->validated('application_id'));

        return redirect()->route('students.show', $student)->with('success', "Étudiant inscrit, matricule {$student->matricule}.");
    }

    public function edit(Student $student)
    {
        return view('schooling.students.form', ['student' => $student, 'application' => null]);
    }

    public function update(StudentRequest $request, Student $student)
    {
        $student->update($request->identity());
        ActivityLog::record('student.update', "Dossier {$student->matricule} corrigé.");

        return redirect()->route('students.show', $student)->with('success', 'Dossier enregistré.');
    }

    public function enrol(Request $request, Student $student)
    {
        $this->enrolments->enrol($student, $this->validatedEnrolment($request));

        return back()->with('success', 'Réinscription enregistrée.');
    }

    public function editEnrolment(Enrolment $enrolment)
    {
        $choices = $this->enrolmentChoices();

        return view('schooling.students.enrolment', [
            ...$choices,
            'enrolment' => $enrolment->load(['student', 'academicYear']),
            'groups' => $this->groups($enrolment->academic_year_id),
        ]);
    }

    public function updateEnrolment(Request $request, Enrolment $enrolment)
    {
        $request->merge(['academic_year_id' => $enrolment->academic_year_id]);
        $this->enrolments->update($enrolment, $this->validatedEnrolment($request));

        return redirect()->route('students.show', $enrolment->student_id)->with('success', 'Inscription enregistrée.');
    }

    public function export(Student $student, StudentExport $export)
    {
        $rows = $export->rows($student);
        ActivityLog::record('student.export', "Export des données du dossier {$student->matricule}.");

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            foreach ($rows as $row) {
                fputcsv($out, $row, ';', '"', '');
            }
        }, "dossier-{$student->matricule}.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    private function validatedEnrolment(Request $request): array
    {
        $data = $request->validate([
            'academic_year_id' => ['required', InSchool::exists('academic_years')],
            'level_id' => ['required', InSchool::exists('levels')],
            'student_group_id' => ['nullable', InSchool::exists('student_groups')],
            'kind' => ['required', Rule::enum(EnrolmentKind::class)],
            'status' => ['required', Rule::enum(EnrolmentStatus::class)],
            'discount' => 'nullable|integer|min:0',
            'discount_reason' => 'nullable|string|max:255',
        ]);
        $data['discount'] = (int) ($data['discount'] ?? 0);
        $data['student_group_id'] ??= null;

        return [...$data, 'has_scholarship' => $request->boolean('has_scholarship')];
    }

    private function enrolmentChoices(): array
    {
        $open = AcademicYear::whereNull('closed_at')->orderByDesc('is_current')->orderByDesc('starts_on')->pluck('label', 'id');

        return [
            'openYears' => $open,
            'levels' => $this->levels(),
            'groups' => $this->groups($open->keys()->all()),
            'kinds' => collect(EnrolmentKind::cases())->mapWithKeys(fn ($kind) => [$kind->value => $kind->label()]),
            'statuses' => $this->statuses(),
        ];
    }

    private function levels()
    {
        return Level::with('program')->get()->sortBy(['program.name', 'position'])
            ->mapWithKeys(fn (Level $level) => [$level->id => "{$level->program->name}, {$level->name}"]);
    }

    private function groups(int|array|null $yearIds)
    {
        return StudentGroup::with(['level.program', 'academicYear'])->whereIn('academic_year_id', (array) $yearIds)->orderBy('name')->get()
            ->mapWithKeys(fn (StudentGroup $group) => [$group->id => "{$group->name} ({$group->level->program->code}, {$group->academicYear->label})"]);
    }

    private function statuses()
    {
        return collect(EnrolmentStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()]);
    }
}
