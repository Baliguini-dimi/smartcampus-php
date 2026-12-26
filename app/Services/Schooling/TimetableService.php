<?php

namespace App\Services\Schooling;

use App\Enums\EnrolmentStatus;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Room;
use App\Models\School;
use App\Models\StudentGroup;
use App\Models\TimetableChange;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Support\CurrentSchool;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimetableService
{
    public function __construct(private CurrentSchool $current) {}

    /**
     * Real classes of a period for a group, a teacher or a room, one-off changes included.
     * Cancelled classes stay in the list with their status, so that people are told.
     *
     * @return Collection<int, Occurrence>
     */
    public function sessions(CarbonInterface $from, CarbonInterface $to, StudentGroup|User|Room $for): Collection
    {
        $from = CarbonImmutable::parse($from->toDateString());
        $to = CarbonImmutable::parse($to->toDateString());

        $slots = TimetableSlot::with(['course.subject', 'course.group', 'course.teacher', 'course.semester', 'room', 'changes.room'])
            ->when($for instanceof StudentGroup, fn (Builder $query) => $query->whereHas('course', fn ($course) => $course->where('student_group_id', $for->id)))
            ->when($for instanceof User, fn (Builder $query) => $query->whereHas('course', fn ($course) => $course->where('teacher_id', $for->id)))
            ->when($for instanceof Room, fn (Builder $query) => $query->where(fn ($room) => $room
                ->where('room_id', $for->id)->orWhereHas('changes', fn ($change) => $change->where('room_id', $for->id))))
            ->get();

        return $this->sorted($slots->flatMap(fn (TimetableSlot $slot) => $this->occurrences($slot, $from, $to))
            ->when($for instanceof Room, fn (Collection $list) => $list->filter(fn (Occurrence $item) => $item->room?->id === $for->id)));
    }

    /**
     * What a person follows: a student his group, a parent the children who granted access, staff their own classes.
     *
     * @return Collection<int, Occurrence>
     */
    public function forUser(User $user, CarbonInterface $from, CarbonInterface $to): Collection
    {
        if (! in_array($user->role, [Role::Student, Role::Guardian], true)) {
            return $this->sessions($from, $to, $user);
        }

        return $this->sorted($this->groupsOf($user)->flatMap(fn (StudentGroup $group) => $this->sessions($from, $to, $group)));
    }

    /** @return Collection<int, StudentGroup> current groups of a student, or of a parent's children */
    public function groupsOf(User $user): Collection
    {
        return Enrolment::with('group')
            ->whereNotNull('student_group_id')->where('status', EnrolmentStatus::Confirmed)
            ->whereHas('academicYear', fn ($year) => $year->where('is_current', true))
            ->whereHas('student', fn ($student) => $user->role === Role::Student
                ? $student->where('user_id', $user->id)
                : $student->whereHas('guardians', fn ($guardian) => $guardian->where('user_id', $user->id)->whereNotNull('granted_at')))
            ->get()->pluck('group')->unique('id')->values();
    }

    /** @param  array{course_id:int, room_id:?int, weekday:int, starts_at:string, ends_at:string, kind:string}  $data */
    public function createSlot(array $data): TimetableSlot
    {
        return DB::transaction(function () use ($data) {
            $this->lock();
            $course = Course::with(['semester.academicYear', 'group'])->findOrFail($data['course_id']);
            $course->semester->assertOpen();
            $this->checkCapacity($data['room_id'] ?? null, $course);

            $clashes = $this->weeklyClashes($course, (int) $data['weekday'], $data['starts_at'], $data['ends_at']);
            $errors = array_filter([
                'room_id' => isset($data['room_id']) && $clashes->contains('room_id', (int) $data['room_id']) ? 'La salle est déjà prise à cet horaire.' : null,
                'teacher' => $course->teacher_id && $clashes->contains(fn ($slot) => $slot->course->teacher_id === $course->teacher_id) ? 'L’enseignant a déjà un cours à cet horaire.' : null,
                'group' => $clashes->contains(fn ($slot) => $slot->course->student_group_id === $course->student_group_id) ? 'Le groupe a déjà un cours à cet horaire.' : null,
            ]);

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            return TimetableSlot::create($data);
        });
    }

    /**
     * One-off change of one class: cancelled, or moved to another day, time or room.
     *
     * @param  array{original_date:string, is_cancelled?:bool, new_date?:?string, starts_at?:?string, ends_at?:?string, room_id?:?int, reason?:?string}  $data
     */
    public function change(TimetableSlot $slot, array $data): TimetableChange
    {
        return DB::transaction(function () use ($slot, $data) {
            $this->lock();
            $slot->load(['course.semester.academicYear', 'course.group', 'course.teacher']);
            $semester = $slot->course->semester;
            $semester->assertOpen();

            $original = CarbonImmutable::parse($data['original_date']);
            $this->checkDay($original, $semester, 'original_date');

            if ($original->dayOfWeekIso !== (int) $slot->weekday) {
                $this->fail('original_date', 'Ce cours n’a pas lieu ce jour-là.');
            }

            $cancelled = (bool) ($data['is_cancelled'] ?? false);
            $values = ['is_cancelled' => $cancelled, 'reason' => $data['reason'] ?? null, 'new_date' => null, 'starts_at' => null, 'ends_at' => null, 'room_id' => null];

            if (! $cancelled) {
                $values = [...$values, ...array_intersect_key($data, array_flip(['new_date', 'starts_at', 'ends_at', 'room_id']))];
                $this->checkMove($slot, $original, $values);
            }

            $change = TimetableChange::where('timetable_slot_id', $slot->id)->whereDate('original_date', $original)->first()
                ?? new TimetableChange(['timetable_slot_id' => $slot->id, 'original_date' => $original]);
            $change->fill($values)->save();
            ActivityLog::record('timetable.change', ($cancelled ? 'Cours annulé' : 'Cours déplacé')." : {$slot->course->subject()->value('name')}, {$original->format('d/m/Y')}.");

            return $change;
        });
    }

    public function deleteSlot(TimetableSlot $slot): void
    {
        $slot->load('course.semester.academicYear');
        $slot->course->semester->assertOpen();

        DB::transaction(function () use ($slot) {
            $slot->changes()->delete();
            $slot->delete();
            ActivityLog::record('timetable.delete', "Créneau {$slot->id} supprimé.");
        });
    }

    /** Refuses a teacher who already teaches at the time of one of the course slots. */
    public function assertTeacherFree(Course $course, int $teacherId): void
    {
        $course->loadMissing(['semester', 'slots']);

        foreach ($course->slots as $slot) {
            $clashes = $this->weeklyClashes($course, (int) $slot->weekday, $slot->starts_at, $slot->ends_at);

            if ($clashes->contains(fn ($other) => $other->course_id !== $course->id && $other->course->teacher_id === $teacherId)) {
                $this->fail('teacher_id', 'L’enseignant a déjà un cours à l’horaire de cette matière.');
            }
        }
    }

    /** Slots of the same weekday and hours, in semesters that run at the same time. */
    private function weeklyClashes(Course $course, int $weekday, string $startsAt, string $endsAt): Collection
    {
        return TimetableSlot::with('course')
            ->where('weekday', $weekday)->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)
            ->whereHas('course.semester', fn ($semester) => $semester
                ->whereDate('starts_on', '<=', $course->semester->ends_on)
                ->whereDate('ends_on', '>=', $course->semester->starts_on))
            ->get();
    }

    private function checkMove(TimetableSlot $slot, CarbonImmutable $original, array $values): void
    {
        $date = $values['new_date'] ? CarbonImmutable::parse($values['new_date']) : $original;
        $startsAt = $values['starts_at'] ?: $slot->starts_at;
        $endsAt = $values['ends_at'] ?: $slot->ends_at;
        $roomId = $values['room_id'] ?: $slot->room_id;
        $this->checkDay($date, $slot->course->semester, 'new_date');

        if ($startsAt >= $endsAt) {
            $this->fail('ends_at', 'L’heure de fin doit suivre l’heure de début.');
        }

        $this->checkCapacity($roomId, $slot->course);

        $targets = array_filter([
            'group' => [$slot->course->group, 'Le groupe a déjà un cours à cet horaire.'],
            'teacher' => $slot->course->teacher ? [$slot->course->teacher, 'L’enseignant a déjà un cours à cet horaire.'] : null,
            'room_id' => $roomId ? [Room::findOrFail($roomId), 'La salle est déjà prise à cet horaire.'] : null,
        ]);

        foreach ($targets as $field => [$target, $message]) {
            $busy = $this->sessions($date, $date, $target)->contains(fn (Occurrence $other) => ! $other->isCancelled()
                && ! ($other->slot->id === $slot->id && $other->originalDate->equalTo($original))
                && $other->overlaps($startsAt, $endsAt));

            if ($busy) {
                $this->fail($field, $message);
            }
        }
    }

    private function checkDay(CarbonImmutable $day, object $semester, string $field): void
    {
        if ($day->toDateString() < $semester->starts_on->toDateString() || $day->toDateString() > $semester->ends_on->toDateString()) {
            $this->fail($field, 'Cette date est hors du semestre du cours.');
        }
    }

    private function checkCapacity(int|string|null $roomId, Course $course): void
    {
        if (! $roomId) {
            return;
        }

        $room = Room::findOrFail($roomId);
        $students = Enrolment::where('student_group_id', $course->student_group_id)->where('status', '!=', EnrolmentStatus::Withdrawn)->count();

        if ($students > $room->capacity) {
            $this->fail('room_id', "La salle {$room->name} a {$room->capacity} places pour {$students} étudiants.");
        }
    }

    /** @return list<Occurrence> */
    private function occurrences(TimetableSlot $slot, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $changes = $slot->changes->keyBy(fn (TimetableChange $change) => $change->original_date->toDateString());
        $semester = $slot->course->semester;
        $day = $from->max(CarbonImmutable::parse($semester->starts_on->toDateString()));
        $end = $to->min(CarbonImmutable::parse($semester->ends_on->toDateString()));
        $day = $day->addDays(((int) $slot->weekday - $day->dayOfWeekIso + 7) % 7);
        $list = [];

        for (; $day->lessThanOrEqualTo($end); $day = $day->addWeek()) {
            if (! $changes->has($day->toDateString())) {
                $list[] = new Occurrence($slot, $day, $slot->starts_at, $slot->ends_at, $slot->room, Occurrence::NORMAL, $day);
            }
        }

        foreach ($changes as $change) {
            $original = CarbonImmutable::parse($change->original_date->toDateString());
            $date = $change->new_date ? CarbonImmutable::parse($change->new_date->toDateString()) : $original;

            if ($date->betweenIncluded($from, $to)) {
                $list[] = new Occurrence(
                    $slot, $date, $change->starts_at ?: $slot->starts_at, $change->ends_at ?: $slot->ends_at,
                    $change->room ?? $slot->room, $change->is_cancelled ? Occurrence::CANCELLED : Occurrence::MOVED, $original, $change->reason,
                );
            }
        }

        return $list;
    }

    private function sorted(Collection $occurrences): Collection
    {
        return $occurrences->sortBy(fn (Occurrence $item) => $item->date->toDateString().' '.$item->startsAt)->values();
    }

    private function lock(): void
    {
        School::whereKey($this->current->id())->lockForUpdate()->first();
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
