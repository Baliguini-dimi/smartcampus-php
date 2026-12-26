<?php

namespace App\Http\Controllers\Schooling;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Semester;
use App\Models\StudentGroup;
use App\Models\Subject;
use App\Services\Schooling\TimetableService;
use App\Support\InSchool;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Which teacher gives a subject to a group. */
class CourseController extends Controller
{
    public function store(Request $request, TimetableService $timetable)
    {
        $data = $request->validate([
            'subject_id' => ['required', InSchool::exists('subjects')],
            'student_group_id' => ['required', InSchool::exists('student_groups')],
            'teacher_id' => ['nullable', InSchool::exists('users')->where('is_active', true)
                ->whereIn('role', [Role::Teacher->value, Role::ProgramHead->value])],
        ]);

        $subject = Subject::with('unit')->findOrFail($data['subject_id']);
        $group = StudentGroup::findOrFail($data['student_group_id']);
        abort_unless($subject->unit->level_id === $group->level_id, 422);

        $semester = Semester::with('academicYear')->where('academic_year_id', $group->academic_year_id)
            ->where('number', $subject->unit->semester_number)->first()
            ?? throw ValidationException::withMessages(['teacher_id' => 'L’année n’a pas de semestre '.$subject->unit->semester_number.'.']);
        $semester->assertOpen();

        $course = Course::firstOrNew(['subject_id' => $subject->id, 'student_group_id' => $group->id, 'semester_id' => $semester->id]);

        if ($course->exists && ($data['teacher_id'] ?? null)) {
            $timetable->assertTeacherFree($course, (int) $data['teacher_id']);
        }

        $course->teacher_id = $data['teacher_id'] ?? null;
        $course->save();

        return back()->with('success', 'Enseignant enregistré.');
    }
}
