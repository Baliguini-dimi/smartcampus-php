<?php

namespace App\Http\Controllers\Schooling;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Room;
use App\Models\StudentGroup;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Services\Schooling\TimetableService;
use App\Support\CurrentSchool;
use App\Support\InSchool;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class TimetableController extends Controller
{
    public function __construct(private TimetableService $timetable, private CurrentSchool $current) {}

    public function index(Request $request)
    {
        $request->validate(['week' => 'nullable|date', 'view' => 'nullable|string|max:30']);
        $user = $request->user();
        $monday = CarbonImmutable::parse($request->query('week') ?? today())->startOfWeek()->startOfDay();
        $sunday = $monday->addDays(6);
        $choices = $this->choices($user);
        // Direction and registrar teach nothing: they land on the first group instead of an empty week.
        $view = (string) ($request->query('view') ?: ($user->hasPermission(Permission::ManageTimetable) ? array_key_first($choices) : ''));

        // A view the person may not ask for is ignored: the list of choices is the access control.
        $occurrences = isset($choices[$view])
            ? $this->timetable->sessions($monday, $sunday, $this->target($view))
            : $this->timetable->forUser($user, $monday, $sunday);
        $canManage = $user->hasPermission(Permission::ManageTimetable);

        return view('schooling.timetable.index', [
            'monday' => $monday,
            'days' => $occurrences->groupBy(fn ($item) => $item->date->toDateString()),
            'choices' => $choices,
            'view' => $view,
            'canManage' => $canManage,
            'rooms' => $canManage ? Room::orderBy('name')->pluck('name', 'id') : collect(),
        ]);
    }

    public function create()
    {
        $year = AcademicYear::current();
        $courses = Course::with(['subject', 'group', 'semester', 'teacher'])
            ->whereHas('semester', fn ($semester) => $semester->where('academic_year_id', $year?->id)->whereNull('closed_at'))->get()
            ->sortBy(['group.name', 'subject.name'])
            ->mapWithKeys(fn (Course $course) => [$course->id => "{$course->group->name} : {$course->subject->name} (semestre {$course->semester->number}, ".($course->teacher?->name ?? 'sans enseignant').')']);

        return view('schooling.timetable.create', ['courses' => $courses, 'rooms' => Room::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $this->timetable->createSlot($request->validate([
            'course_id' => ['required', InSchool::exists('courses')],
            'room_id' => ['nullable', InSchool::exists('rooms')],
            'weekday' => 'required|integer|min:1|max:7',
            'starts_at' => 'required|date_format:H:i',
            'ends_at' => 'required|date_format:H:i|after:starts_at',
            'kind' => 'required|in:CM,TD,TP',
        ]));

        return redirect()->route('timetable.index')->with('success', 'Créneau ajouté.');
    }

    public function change(Request $request)
    {
        $data = $request->validate([
            'slot_id' => ['required', InSchool::exists('timetable_slots')],
            'original_date' => 'required|date_format:Y-m-d',
            'new_date' => 'nullable|date_format:Y-m-d',
            'starts_at' => 'nullable|date_format:H:i',
            'ends_at' => 'nullable|date_format:H:i',
            'room_id' => ['nullable', InSchool::exists('rooms')],
            'reason' => 'nullable|string|max:255',
        ]);

        $this->timetable->change(TimetableSlot::findOrFail($data['slot_id']), [...$data, 'is_cancelled' => $request->boolean('is_cancelled')]);

        return back()->with('success', 'Changement enregistré et signalé sur l’emploi du temps.');
    }

    public function destroy(TimetableSlot $slot)
    {
        $this->timetable->deleteSlot($slot);

        return back()->with('success', 'Créneau supprimé.');
    }

    public function storeRoom(Request $request)
    {
        Room::create($request->validate([
            'name' => ['required', 'string', 'max:60', InSchool::unique('rooms', 'name')],
            'capacity' => 'required|integer|min:1|max:5000',
        ]));

        return back()->with('success', 'Salle ajoutée.');
    }

    /** @return array<string, string> other timetables this person may open, such as "group-3", "teacher-8", "room-2" */
    private function choices(User $user): array
    {
        $choices = [];
        $year = AcademicYear::current();
        $groups = StudentGroup::with('level.program')->where('academic_year_id', $year?->id)->orderBy('name');

        if ($user->hasPermission(Permission::ManageTimetable)) {
            foreach ($groups->get() as $group) {
                $choices["group-{$group->id}"] = "Groupe {$group->name} ({$group->level->program->code})";
            }
            foreach ($this->current->get()->users()->whereIn('role', [Role::Teacher, Role::ProgramHead])->orderBy('name')->get() as $teacher) {
                $choices["teacher-{$teacher->id}"] = "Enseignant : {$teacher->name}";
            }
            foreach (Room::orderBy('name')->get() as $room) {
                $choices["room-{$room->id}"] = "Salle {$room->name}";
            }
        } elseif ($user->role === Role::ProgramHead) {
            foreach ($groups->whereHas('level.program', fn ($program) => $program->where('head_id', $user->id))->get() as $group) {
                $choices["group-{$group->id}"] = "Groupe {$group->name} ({$group->level->program->code})";
            }
        }

        return $choices;
    }

    private function target(string $view): StudentGroup|User|Room
    {
        [$type, $id] = explode('-', $view);

        return match ($type) {
            'group' => StudentGroup::findOrFail($id),
            'room' => Room::findOrFail($id),
            default => $this->current->get()->users()->findOrFail($id),
        };
    }
}
