<?php

namespace App\Services\Dashboard;

use App\Enums\ApplicationStatus;
use App\Enums\AssessmentStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Absence;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Application;
use App\Models\Assessment;
use App\Models\CashSession;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\StudentGuardian;
use App\Models\User;
use App\Services\Finance\FinanceStats;
use App\Services\Grading\RecordService;
use App\Services\Schooling\AttendanceService;
use App\Services\Schooling\MessagingService;
use App\Services\Schooling\TimetableService;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** What each person needs first when they arrive. Figures lead to the screen that explains them. */
class DashboardService
{
    public function __construct(
        private FinanceStats $finance,
        private TimetableService $timetable,
        private AttendanceService $attendance,
        private MessagingService $messages,
        private RecordService $records,
    ) {}

    public function for(User $user): array
    {
        $year = AcademicYear::current();

        return [
            'year' => $year,
            'announcements' => Announcement::visibleTo($user)
                ->whereNotNull('published_at')->where('published_at', '<=', now())
                ->where(fn (Builder $date) => $date->whereNull('expires_on')->orWhereDate('expires_on', '>=', today()))
                ->orderByDesc('is_urgent')->orderByDesc('published_at')->limit(3)->get(),
            'unread' => $this->messages->unreadCount($user),
            'classes' => $this->classes($user),
        ] + match ($user->role) {
            Role::Director => $this->director($user, $year),
            Role::Registrar => $this->registrar($user, $year),
            Role::ProgramHead => $this->programHead($user, $year),
            Role::Accountant => $this->accountant($user, $year),
            Role::Teacher => ['tasks' => $this->teacherTasks($user)],
            Role::Student => $this->student($user),
            Role::Guardian => $this->guardian($user),
            default => [],
        };
    }

    private function director(User $user, ?AcademicYear $year): array
    {
        $totals = $this->finance->totals($year?->id);

        return [
            'figures' => [
                $this->figure('Étudiants inscrits', $this->number($this->enrolled($year)->count()), 'students.index'),
                $this->figure('Encaissé cette année', Money::format($totals['collected']), 'payments.index', 'sur '.Money::format($totals['expected'])),
                $this->figure('En retard cette année', Money::format($totals['overdue']), 'arrears.index', $this->count($totals['late_students'], 'inscription'), ['year' => $year?->id]),
            ],
            'tasks' => $this->tasks([
                ['Notes à valider', $this->toValidate($user), 'validation.index'],
                ['Annulations de reçu à confirmer', $this->finance->pendingCancellations(), 'payments.index'],
                ['Préinscriptions à étudier', $this->newApplications(), 'applications.index'],
            ]),
            'months' => $this->months(),
            'absences' => $this->absencesByWeek($year),
            'programs' => $this->byProgram($year),
        ];
    }

    private function registrar(User $user, ?AcademicYear $year): array
    {
        return [
            'figures' => [
                $this->figure('Étudiants inscrits', $this->number($this->enrolled($year)->count()), 'students.index'),
                $this->figure('Absences cette semaine', $this->number($this->absencesSince(today()->startOfWeek())), 'absences.index'),
            ],
            'tasks' => $this->tasks([
                ['Préinscriptions à étudier', $this->newApplications(), 'applications.index'],
                ['Inscriptions en attente', Enrolment::where('status', EnrolmentStatus::Pending)->when($year, fn ($query) => $query->where('academic_year_id', $year->id))->count(), 'students.index'],
            ]),
            'absences' => $this->absencesByWeek($year),
            'programs' => $this->byProgram($year),
        ];
    }

    private function programHead(User $user, ?AcademicYear $year): array
    {
        return [
            'figures' => [$this->figure('Étudiants de mes filières', $this->number($this->enrolled($year)
                ->whereHas('level.program', fn ($program) => $program->where('head_id', $user->id))->count()), 'students.index')],
            'tasks' => $this->tasks([['Notes à valider', $this->toValidate($user), 'validation.index']])->concat($this->teacherTasks($user)),
        ];
    }

    private function accountant(User $user, ?AcademicYear $year): array
    {
        $totals = $this->finance->totals($year?->id);
        $today = Payment::whereNull('cancelled_at')->where('method', '!=', PaymentMethod::Opening->value)->where('paid_at', '>=', today());

        return [
            'figures' => [
                $this->figure('Encaissé aujourd’hui', Money::format((int) (clone $today)->sum('amount')), 'payments.index', $this->count((clone $today)->count(), 'reçu')),
                $this->figure('En retard cette année', Money::format($totals['overdue']), 'arrears.index', $this->count($totals['late_students'], 'inscription'), ['year' => $year?->id]),
                $this->figure('Ma caisse', CashSession::where('user_id', $user->id)->whereNull('closed_at')->exists() ? 'Ouverte' : 'Fermée', 'cash.index'),
            ],
            'months' => $this->months(),
            'methods' => $this->finance->byMethod(today()->subDays(29), today()),
        ];
    }

    private function teacherTasks(User $user): Collection
    {
        $mine = fn (string $status) => Assessment::where('status', $status)->whereHas('course', fn ($course) => $course->where('teacher_id', $user->id));

        return $this->tasks([
            ['Notes en brouillon', $mine(AssessmentStatus::Draft->value)->count(), 'assessments.index'],
            ['Notes envoyées, en attente de validation', $mine(AssessmentStatus::Submitted->value)->count(), 'assessments.index'],
        ]);
    }

    private function student(User $user): array
    {
        $student = $user->student;

        if ($student === null) {
            return ['missing' => true];
        }

        return $this->file($student);
    }

    private function guardian(User $user): array
    {
        return ['children' => StudentGuardian::with('student')->where('user_id', $user->id)->whereNotNull('granted_at')->get()
            ->map(fn (StudentGuardian $link) => ['student' => $link->student] + $this->file($link->student))];
    }

    private function file($student): array
    {
        $record = $this->records->grades($student);
        $enrolments = $this->records->fees($student);

        return [
            'grades' => $record['grades']->flatten(1)->sortByDesc(fn ($grade) => $grade->assessment->published_at)->take(5)->values(),
            'result' => $record['results']->first(),
            'balance' => $enrolments->sum(fn (Enrolment $enrolment) => max(0, $enrolment->balance())),
            'overdue' => $enrolments->sum(fn (Enrolment $enrolment) => $enrolment->overdue()),
            'next' => $enrolments->first()?->instalments->where('due_on', '>=', today())->sortBy('due_on')->first(),
            'missed' => $this->attendance->totals($student),
        ];
    }

    /** Classes of today, or of the next day that has some. */
    private function classes(User $user): Collection
    {
        if (! in_array($user->role, [Role::Student, Role::Guardian, Role::Teacher, Role::ProgramHead], true)) {
            return collect();
        }

        $all = $this->timetable->forUser($user, today(), today()->addDays(7));

        return $all->filter(fn ($class) => $class->date->isSameDay($all->first()->date))->values();
    }

    private function enrolled(?AcademicYear $year): Builder
    {
        return Enrolment::where('status', EnrolmentStatus::Confirmed)->where('academic_year_id', $year?->id);
    }

    private function toValidate(User $user): int
    {
        return Assessment::where('status', AssessmentStatus::Submitted)
            ->whereHas('course', fn ($course) => $course->where(fn ($other) => $other->whereNull('teacher_id')->orWhere('teacher_id', '!=', $user->id))
                ->when($user->role === Role::ProgramHead, fn ($query) => $query->whereHas('subject.unit.level.program', fn ($program) => $program->where('head_id', $user->id))))
            ->count();
    }

    private function newApplications(): int
    {
        return Application::whereIn('status', [ApplicationStatus::Received, ApplicationStatus::InReview])->count();
    }

    private function absencesSince($day): int
    {
        return Absence::where('is_late', false)->whereHas('classSession', fn ($session) => $session->where('held_on', '>=', $day->toDateString()))->count();
    }

    private function months(): array
    {
        return array_map(fn ($month) => ['label' => mb_substr($month['label'], 0, 4)] + $month, $this->finance->monthly(12));
    }

    /** Absences for 100 expected students, week by week: raw counts would only follow the number of classes. */
    private function absencesByWeek(?AcademicYear $year): array
    {
        $first = today()->startOfWeek()->subWeeks(7);

        if ($year === null) {
            return [];
        }

        $sizes = Enrolment::where('status', EnrolmentStatus::Confirmed)->where('academic_year_id', $year->id)->whereNotNull('student_group_id')
            ->toBase()->groupBy('student_group_id')->selectRaw('student_group_id, COUNT(*) as total')->pluck('total', 'student_group_id');
        $sessions = ClassSession::where('held_on', '>=', $first->toDateString())
            ->join('courses', fn ($join) => $join->on('courses.id', '=', 'class_sessions.course_id')->on('courses.school_id', '=', 'class_sessions.school_id'))
            ->withCount(['absences' => fn ($query) => $query->where('is_late', false)])
            ->addSelect('courses.student_group_id')->toBase()->get();

        return collect(range(0, 7))->map(function (int $week) use ($first, $sessions, $sizes) {
            $from = $first->copy()->addWeeks($week);
            $in = $sessions->filter(fn ($row) => substr($row->held_on, 0, 10) >= $from->toDateString() && substr($row->held_on, 0, 10) <= $from->copy()->addDays(6)->toDateString());
            $expected = $in->sum(fn ($row) => $sizes[$row->student_group_id] ?? 0);

            return ['label' => $from->format('d/m'), 'value' => $expected ? (int) round($in->sum('absences_count') * 100 / $expected) : 0];
        })->all();
    }

    private function byProgram(?AcademicYear $year): array
    {
        return $this->enrolled($year)->with('level.program:id,school_id,name')->get(['id', 'school_id', 'level_id'])
            ->groupBy(fn (Enrolment $enrolment) => $enrolment->level->program->name)
            ->map(fn ($list, $name) => ['label' => $name, 'value' => $list->count()])->sortByDesc('value')->values()->all();
    }

    private function figure(string $label, string $value, string $route, ?string $note = null, array $query = []): array
    {
        return compact('label', 'value', 'route', 'note', 'query');
    }

    private function tasks(array $tasks): Collection
    {
        return collect($tasks)->map(fn ($task) => ['label' => $task[0], 'count' => $task[1], 'route' => $task[2]]);
    }

    private function number(int $value): string
    {
        return number_format($value, 0, ',', ' ');
    }

    private function count(int $value, string $word): string
    {
        return $this->number($value).' '.$word.($value > 1 ? 's' : '');
    }
}
