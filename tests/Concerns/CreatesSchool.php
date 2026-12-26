<?php

namespace Tests\Concerns;

use App\Enums\EnrolmentKind;
use App\Enums\EnrolmentStatus;
use App\Enums\Role;
use App\Http\Middleware\EnsureTwoFactor;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Program;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentGroup;
use App\Models\User;
use App\Support\CurrentSchool;

/** A small school: one licence, one group, two units of 15 credits with one subject each. */
trait CreatesSchool
{
    protected function createSchool(string $name = 'École Test'): School
    {
        $school = School::create([
            'name' => $name, 'short_name' => $name, 'slug' => str($name)->slug(),
            'subscription_expires_on' => today()->addYear(),
        ]);

        $this->inSchool($school, function () {
            $year = AcademicYear::create(['label' => '2026-2027', 'starts_on' => today()->subMonths(3), 'ends_on' => today()->addMonths(7), 'is_current' => true]);
            $semester = $year->semesters()->create(['number' => 1, 'starts_on' => today()->subMonths(3), 'ends_on' => today()->addMonths(2)]);
            $program = Program::create(['name' => 'Informatique', 'code' => 'INFO', 'cycle' => 'licence']);
            $level = $program->levels()->create(['name' => 'Licence 1', 'position' => 1, 'annual_fee' => 600000, 'assigned_fee' => 150000, 'instalments' => 3]);
            $group = $level->groups()->create(['academic_year_id' => $year->id, 'name' => 'L1 A']);

            foreach (['ALGO' => 'Algorithmique', 'MATH' => 'Mathématiques'] as $code => $name) {
                $unit = $level->units()->create(['semester_number' => 1, 'code' => "UE-$code", 'name' => $name, 'credits' => 15]);
                $subject = $unit->subjects()->create(['code' => $code, 'name' => $name, 'coefficient' => 2]);
                Course::create(['subject_id' => $subject->id, 'student_group_id' => $group->id, 'semester_id' => $semester->id]);
            }
        });

        return $school;
    }

    protected function inSchool(School $school, callable $callback): mixed
    {
        return app(CurrentSchool::class)->during($school, $callback);
    }

    protected function createMember(School $school, Role $role, array $attributes = []): User
    {
        return User::factory()->create(['role' => $role, 'school_id' => $school->id, ...$attributes]);
    }

    protected function createStudent(School $school, string $lastName = 'Koffi', ?User $account = null): Student
    {
        return $this->inSchool($school, function () use ($lastName, $account) {
            $group = StudentGroup::with('level')->firstOrFail();
            $student = Student::create([
                'last_name' => $lastName, 'first_names' => 'Awa Marie', 'user_id' => $account?->id,
                'matricule' => 'T'.str_pad((string) (Student::count() + 1), 4, '0', STR_PAD_LEFT), 'birth_date' => '2005-03-12',
            ]);
            Enrolment::create([
                'student_id' => $student->id, 'academic_year_id' => $group->academic_year_id, 'level_id' => $group->level_id,
                'student_group_id' => $group->id, 'kind' => EnrolmentKind::Unassigned, 'status' => EnrolmentStatus::Confirmed, 'enrolled_on' => today(),
            ]);

            return $student;
        });
    }

    /** Signs in, second factor included. */
    protected function enter(User $user): static
    {
        if ($user->role->requiresTwoFactor() && ! $user->two_factor_confirmed_at) {
            $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        }

        return $this->actingAs($user)->withSession([EnsureTwoFactor::SESSION => $user->id]);
    }
}
