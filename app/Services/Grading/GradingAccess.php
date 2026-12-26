<?php

namespace App\Services\Grading;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Assessment;
use App\Models\Course;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Who may act on which marks, and when. The route permission is never enough on its own. */
class GradingAccess
{
    public const COURSE_RELATIONS = ['subject.unit.level.program', 'semester.academicYear', 'group', 'teacher'];

    public function isOpen(Semester $semester): bool
    {
        $semester->loadMissing('academicYear');

        return $semester->closed_at === null && $semester->academicYear->closed_at === null;
    }

    public function assertOpen(Semester $semester): void
    {
        if (! $this->isOpen($semester)) {
            throw ValidationException::withMessages(['semester' => 'Ce semestre est clos : plus rien ne peut y être modifié.']);
        }
    }

    public function assertTeaches(Course $course, User $user): void
    {
        abort_unless($user->hasPermission(Permission::EnterGrades) && (int) $course->teacher_id === $user->id, 403, 'Ce cours n’est pas le vôtre.');
    }

    /** The direction reviews everything, a program head only their programs. */
    public function isInScope(Course $course, User $user): bool
    {
        if (! $user->hasPermission(Permission::ValidateGrades)) {
            return false;
        }

        $course->loadMissing('subject.unit.level.program');

        return $user->role === Role::Director || (int) $course->subject->unit->level->program->head_id === $user->id;
    }

    /** Nobody reviews marks they entered, sent, or whose course they teach. */
    public function isIndependent(Assessment $assessment, User $user): bool
    {
        $assessment->loadMissing('course');

        return (int) $assessment->course->teacher_id !== $user->id
            && (int) $assessment->submitted_by !== $user->id
            && ! $assessment->grades()->where('entered_by', $user->id)->exists();
    }

    public function assertReviewer(Assessment $assessment, User $user): void
    {
        $assessment->loadMissing('course');
        abort_unless($this->isInScope($assessment->course, $user), 403, 'Cette évaluation ne relève pas de vous.');
        abort_unless($this->isIndependent($assessment, $user), 403, 'Vous ne pouvez pas valider des notes que vous avez saisies, envoyées ou dont vous donnez le cours.');
    }
}
