<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Course;
use App\Models\Student;
use App\Models\StudentGroup;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use LogicException;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

class IsolationTest extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    public function test_a_school_reads_only_its_own_data(): void
    {
        [$one, $two] = [$this->createSchool('Une'), $this->createSchool('Deux')];
        $this->createStudent($one, 'Kouassi');
        $other = $this->createStudent($two, 'Traore');

        $this->inSchool($one, function () use ($other) {
            $this->assertSame(['Kouassi'], Student::pluck('last_name')->all());
            $this->assertNull(Student::find($other->id));
        });
    }

    public function test_without_a_school_every_query_fails(): void
    {
        $this->createSchool();
        $this->expectException(LogicException::class);
        Student::count();
    }

    public function test_a_record_cannot_be_moved_or_created_in_another_school(): void
    {
        [$one, $two] = [$this->createSchool('Une'), $this->createSchool('Deux')];
        $student = $this->createStudent($one);
        $this->inSchool($one, fn () => $student->fill(['school_id' => $two->id]));
        $this->assertSame($one->id, $student->school_id);
        $this->expectException(LogicException::class);
        $this->inSchool($one, fn () => $student->forceFill(['school_id' => $two->id])->save());
    }

    public function test_the_database_refuses_a_link_between_two_schools(): void
    {
        [$one, $two] = [$this->createSchool('Une'), $this->createSchool('Deux')];
        $foreign = $this->inSchool($two, fn () => StudentGroup::first());
        $this->expectException(QueryException::class);
        $this->inSchool($one, fn () => Course::first()->update(['student_group_id' => $foreign->id]));
    }

    public function test_the_address_of_a_record_from_another_school_does_not_exist(): void
    {
        Route::middleware(['web', 'auth', 'school'])->get('_test/{student}', fn (Student $student) => $student->last_name);
        [$one, $two] = [$this->createSchool('Une'), $this->createSchool('Deux')];
        [$mine, $other] = [$this->createStudent($one, 'Kouassi'), $this->createStudent($two, 'Traore')];
        $this->enter($this->createMember($one, Role::Registrar));

        $this->get("_test/{$mine->id}")->assertOk()->assertSee('Kouassi');
        $this->get("_test/{$other->id}")->assertNotFound();
    }
}
