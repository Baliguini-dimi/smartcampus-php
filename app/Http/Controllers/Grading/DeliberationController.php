<?php

namespace App\Http\Controllers\Grading;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Deliberation;
use App\Models\Program;
use App\Models\Semester;
use App\Models\SemesterResult;
use App\Models\StudentGroup;
use App\Services\Grading\GradingAccess;
use App\Services\Grading\ResultService;
use App\Services\PdfService;
use Illuminate\Http\Request;

class DeliberationController extends Controller
{
    public function __construct(private ResultService $results, private GradingAccess $access) {}

    public function index(Request $request)
    {
        $filters = $request->validate(['year' => 'nullable|integer', 'program' => 'nullable|integer', 'state' => 'nullable|in:open,closed']);
        $years = AcademicYear::orderByDesc('starts_on')->pluck('label', 'id');
        $yearId = $filters['year'] ?? AcademicYear::current()?->id ?? $years->keys()->first();

        // A group is still open while one semester of its year has no first session closed.
        $openSemester = fn ($semester) => $semester->whereNotExists(fn ($jury) => $jury->selectRaw('1')->from('deliberations')
            ->whereColumn('deliberations.semester_id', 'semesters.id')
            ->whereColumn('deliberations.student_group_id', 'student_groups.id')
            ->where('deliberations.session', 1));

        $groups = StudentGroup::where('academic_year_id', $yearId)
            ->when($filters['program'] ?? null, fn ($query, $id) => $query->whereHas('level', fn ($level) => $level->where('program_id', $id)))
            ->when(($filters['state'] ?? null) === 'open', fn ($query) => $query->whereHas('academicYear.semesters', $openSemester))
            ->when(($filters['state'] ?? null) === 'closed', fn ($query) => $query->whereDoesntHave('academicYear.semesters', $openSemester))
            ->with('level.program', 'academicYear.semesters')->orderBy('name')->paginate(25)->withQueryString();

        $closed = Deliberation::whereIn('student_group_id', $groups->pluck('id'))->get()
            ->mapWithKeys(fn ($item) => ["{$item->student_group_id}-{$item->semester_id}-{$item->session}" => $item]);

        return view('grading.deliberations.index', [
            'groups' => $groups, 'closed' => $closed, 'filters' => $filters, 'years' => $years, 'yearId' => $yearId,
            'programs' => Program::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function show(Request $request, StudentGroup $group, Semester $semester)
    {
        $session = $request->query('session') === '2' ? 2 : 1;
        $group->load('level.program', 'academicYear', 'school');
        $semester->load('academicYear');
        abort_unless((int) $semester->academic_year_id === (int) $group->academic_year_id, 404);

        $deliberation = Deliberation::where(['student_group_id' => $group->id, 'semester_id' => $semester->id, 'session' => $session])->first();
        $hasFirst = $session === 1 ? $deliberation !== null
            : Deliberation::where(['student_group_id' => $group->id, 'semester_id' => $semester->id, 'session' => 1])->exists();

        if ($session === 2 && ! $hasFirst) {
            return redirect()->route('deliberations.show', [$group, $semester])->withErrors(['deliberation' => 'Clôturez d’abord la première session.']);
        }

        return view('grading.deliberations.show', [
            'group' => $group,
            'semester' => $semester,
            'session' => $session,
            'hasFirst' => $hasFirst,
            'deliberation' => $deliberation,
            'isOpen' => $this->access->isOpen($semester),
            'results' => $deliberation
                ? $deliberation->results()->where('is_latest', true)->with('student')->get()->sortBy(fn ($result) => $result->student->last_name)->values()
                : collect(),
            'preview' => $deliberation ? null : $this->results->preview($group, $semester, $session),
            'resits' => $session === 1 && $deliberation ? $this->results->resitList($group, $semester) : collect(),
        ]);
    }

    public function close(Request $request, StudentGroup $group, Semester $semester)
    {
        $data = $request->validate([
            'session' => ['required', 'in:1,2'],
            'held_on' => ['required', 'date', 'before_or_equal:today'],
            'jury' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'accept_incomplete' => ['nullable', 'boolean'],
        ], attributes: ['held_on' => 'date de la délibération']);

        $minutes = ['held_on' => $data['held_on'], 'jury' => $data['jury'] ?? null, 'notes' => $data['notes'] ?? null];
        $session = (int) $data['session'];
        $this->results->close($group, $semester, $session, $minutes, (bool) ($data['accept_incomplete'] ?? false), $request->user());

        return redirect()->route('deliberations.show', [$group, $semester, 'session' => $session])->with('success', 'Délibération close.');
    }

    public function revise(Request $request, SemesterResult $result)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], attributes: ['reason' => 'motif']);
        $version = $this->results->revise($result, $data['reason'], $request->user());

        return back()->with('success', "Résultat corrigé : version {$version->version}. L’ancienne reste conservée.");
    }

    public function minutes(Deliberation $deliberation, PdfService $pdf)
    {
        $deliberation->load('group.school', 'group.level.program', 'semester.academicYear');
        $results = $deliberation->results()->where('is_latest', true)->get()->sortBy(fn ($result) => $result->snapshot['student']['last_name'])->values();
        $content = $pdf->render('pdf.minutes', compact('deliberation', 'results'), 'A4', 'landscape');

        return $pdf->response($content, "pv-{$deliberation->group->name}-s{$deliberation->semester->number}-session-{$deliberation->session}");
    }
}
