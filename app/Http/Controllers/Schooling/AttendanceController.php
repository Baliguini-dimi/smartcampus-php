<?php

namespace App\Http\Controllers\Schooling;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassSession;
use App\Models\Course;
use App\Services\Schooling\AttendanceService;
use App\Services\Schooling\TimetableService;
use App\Support\InSchool;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request, TimetableService $timetable)
    {
        $request->validate(['date' => 'nullable|date']);
        $date = CarbonImmutable::parse($request->query('date') ?? today())->startOfDay();
        $teacher = $request->user();

        return view('schooling.attendance.index', [
            'date' => $date,
            'classes' => $timetable->sessions($date, $date, $teacher)->reject->isCancelled(),
            'called' => ClassSession::whereDate('held_on', $date)->whereHas('course', fn ($course) => $course->where('teacher_id', $teacher->id))
                ->get()->keyBy(fn (ClassSession $session) => "{$session->course_id}-{$session->starts_at}"),
            'courses' => Course::with(['subject', 'group'])->where('teacher_id', $teacher->id)
                ->whereHas('semester', fn ($semester) => $semester->where('academic_year_id', AcademicYear::current()?->id)->whereNull('closed_at'))
                ->get()->mapWithKeys(fn (Course $course) => [$course->id => "{$course->group->name} : {$course->subject->name}"]),
        ]);
    }

    public function show(Request $request, Course $course)
    {
        abort_unless($course->teacher_id === $request->user()->id, 403);
        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'starts_at' => 'required|date_format:H:i',
            'ends_at' => 'required|date_format:H:i|after:starts_at',
        ]);
        $session = ClassSession::with('absences')->where('course_id', $course->id)
            ->whereDate('held_on', $data['date'])->where('starts_at', $data['starts_at'])->first();

        return view('schooling.attendance.show', [
            'course' => $course->load(['subject', 'group']),
            'students' => $course->students(),
            'session' => $session,
            'call' => $data,
            'marks' => $session?->absences->mapWithKeys(fn ($absence) => [$absence->student_id => $absence->is_late ? 'late' : 'absent'])->all() ?? [],
        ]);
    }

    public function store(Request $request, AttendanceService $attendance)
    {
        $data = $request->validate([
            'course_id' => ['required', InSchool::exists('courses')],
            'held_on' => 'required|date_format:Y-m-d',
            'starts_at' => 'required|date_format:H:i',
            'ends_at' => 'required|date_format:H:i',
            'marks' => 'present|array',
            'marks.*' => 'in:absent,late',
        ]);

        $attendance->call($request->user(), Course::findOrFail($data['course_id']), $data['held_on'], $data['starts_at'], $data['ends_at'], $data['marks']);
        $count = count($data['marks']);

        return response()->json(['message' => $count === 0 ? 'Appel enregistré : tout le monde est présent.' : "Appel enregistré : $count absent(s) ou en retard."]);
    }
}
