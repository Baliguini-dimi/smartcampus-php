<?php

namespace App\Http\Controllers\Schooling;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Student;
use App\Services\Schooling\AttendanceService;
use App\Support\CurrentSchool;
use Illuminate\Http\Request;

class AbsenceController extends Controller
{
    public function __construct(private AttendanceService $attendance) {}

    public function index(Request $request, CurrentSchool $current)
    {
        $year = AcademicYear::current();
        $threshold = (int) $current->get()->rules()['absence_alert_hours'];
        $students = Student::visibleTo($request->user())->select('id');

        $absences = Absence::with(['student', 'classSession.course.subject', 'classSession.course.group'])
            ->whereIn('student_id', $students)
            ->when($year, fn ($query) => $this->attendance->inYear($query, $year))
            ->when($request->query('status') === 'open', fn ($query) => $query->whereNull('justified_at'))
            ->when((int) $request->query('student'), fn ($query, $id) => $query->where('student_id', $id))
            ->orderByDesc('id')->paginate(25)->withQueryString();

        // Unjustified hours of the year, for the students at or above the threshold.
        $alerts = $year ? Student::visibleTo($request->user())
            ->withSum(['absences as missed' => fn ($query) => $this->attendance->inYear($query, $year)->where('is_late', false)->whereNull('justified_at')], 'minutes')
            ->get()->filter(fn (Student $student) => $student->missed >= $threshold * 60)->sortByDesc('missed')->values() : collect();

        return view('schooling.absences.index', ['absences' => $absences, 'alerts' => $alerts, 'threshold' => $threshold, 'year' => $year]);
    }

    public function justify(Request $request, Absence $absence)
    {
        $data = $request->validate(['justification' => 'required|string|max:255']);
        $absence->load(['student', 'classSession.course.semester.academicYear']);
        $absence->classSession->course->semester->assertOpen();

        $absence->update([...$data, 'justified_at' => now(), 'justified_by' => $request->user()->id]);
        ActivityLog::record('absence.justify', "Absence justifiée (dossier {$absence->student->matricule}).");

        return $request->expectsJson()
            ? response()->json(['message' => 'Absence justifiée.'])
            : back()->with('success', 'Absence justifiée.');
    }
}
