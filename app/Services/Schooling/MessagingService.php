<?php

namespace App\Services\Schooling;

use App\Enums\EnrolmentStatus;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Message;
use App\Models\Student;
use App\Models\Thread;
use App\Models\ThreadMember;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Threads between members of one school. Who may start one with whom is decided here. */
class MessagingService
{
    public function __construct(private CurrentSchool $current) {}

    public function recipientsFor(User $user): Builder
    {
        $query = User::query()->where('school_id', $this->current->id())->where('is_active', true)->whereKeyNot($user->id);
        $team = array_map(fn (Role $role) => $role->value, Role::team());

        return match ($user->role) {
            Role::Guardian => $query->where('role', Role::Registrar),
            Role::Student => $query->where(fn (Builder $allowed) => $allowed
                ->where('role', Role::Registrar)->orWhereIn('id', $this->teachersOf($user))),
            Role::Teacher => $query->where(fn (Builder $allowed) => $allowed
                ->whereIn('role', $team)->orWhereIn('id', $this->studentsOfTeacher($user))),
            Role::ProgramHead => $query->where(fn (Builder $allowed) => $allowed
                ->whereIn('role', $team)->orWhereIn('id', $this->studentsOfTeacher($user))->orWhereIn('id', $this->studentsOfHead($user))),
            default => $query,
        };
    }

    public function open(User $sender, User $recipient, string $subject, string $body): Thread
    {
        abort_unless($this->recipientsFor($sender)->whereKey($recipient->id)->exists(), 403);

        return DB::transaction(function () use ($sender, $recipient, $subject, $body) {
            $thread = Thread::create(['created_by' => $sender->id, 'subject' => $subject]);
            $thread->members()->create(['user_id' => $sender->id]);
            $thread->members()->create(['user_id' => $recipient->id]);
            $this->reply($thread, $sender, $body);

            return $thread;
        });
    }

    public function reply(Thread $thread, User $sender, string $body): Message
    {
        abort_unless($thread->members()->where('user_id', $sender->id)->exists(), 404);

        return DB::transaction(function () use ($thread, $sender, $body) {
            $message = $thread->messages()->create(['user_id' => $sender->id, 'body' => $body]);
            $thread->update(['last_message_at' => now()]);
            $thread->members()->where('user_id', '!=', $sender->id)->update(['read_at' => null]);
            $thread->members()->where('user_id', $sender->id)->update(['read_at' => now()]);

            return $message;
        });
    }

    public function markRead(Thread $thread, User $user): void
    {
        $thread->members()->where('user_id', $user->id)->update(['read_at' => now()]);
    }

    public function unreadCount(User $user): int
    {
        return ThreadMember::where('user_id', $user->id)->whereNull('read_at')->count();
    }

    private function teachersOf(User $student): array
    {
        return Course::whereNotNull('teacher_id')
            ->whereHas('group.enrolments', fn ($enrolment) => $enrolment
                ->where('status', EnrolmentStatus::Confirmed)
                ->whereHas('student', fn ($query) => $query->where('user_id', $student->id))
                ->whereHas('academicYear', fn ($year) => $year->where('is_current', true)))
            ->pluck('teacher_id')->all();
    }

    private function studentsOfTeacher(User $teacher): array
    {
        return $this->accountsOfGroups(fn ($group) => $group->whereHas('courses', fn ($course) => $course->where('teacher_id', $teacher->id)));
    }

    private function studentsOfHead(User $head): array
    {
        return $this->accountsOfGroups(fn ($group) => $group->whereHas('level.program', fn ($program) => $program->where('head_id', $head->id)));
    }

    private function accountsOfGroups(callable $groups): array
    {
        return Student::whereNotNull('user_id')
            ->whereHas('enrolments', fn ($enrolment) => $enrolment
                ->where('status', EnrolmentStatus::Confirmed)
                ->whereHas('academicYear', fn ($year) => $year->where('is_current', true))
                ->whereHas('group', $groups))
            ->pluck('user_id')->all();
    }
}
