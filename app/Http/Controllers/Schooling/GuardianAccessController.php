<?php

namespace App\Http\Controllers\Schooling;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Services\Schooling\StudentAccountService;
use Illuminate\Http\Request;

/** The student's own choice about his parents. Only an adult decides. */
class GuardianAccessController extends Controller
{
    public function index(Request $request)
    {
        $student = Student::with('guardians.user')->where('user_id', $request->user()->id)->firstOrFail();

        return view('schooling.students.guardians', ['student' => $student]);
    }

    public function update(Request $request, StudentGuardian $guardian, StudentAccountService $accounts)
    {
        $guardian->load('student');
        abort_unless($guardian->student->user_id === $request->user()->id && $guardian->student->isAdult(), 403);
        $accounts->setAccess($guardian, $request->boolean('granted'));

        return back()->with('success', 'Votre choix est enregistré.');
    }
}
