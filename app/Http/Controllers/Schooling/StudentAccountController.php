<?php

namespace App\Http\Controllers\Schooling;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Services\Schooling\Phone;
use App\Services\Schooling\StudentAccountService;
use Illuminate\Http\Request;

class StudentAccountController extends Controller
{
    public function __construct(private StudentAccountService $accounts) {}

    public function store(Request $request, Student $student)
    {
        $data = $request->validate(['email' => 'required|email|max:255']);

        return $this->withPassword($student, $this->accounts->openStudentAccount($student, $data['email']));
    }

    public function storeGuardian(Request $request, Student $student)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => ['nullable', 'string', 'max:30', Phone::rule()],
            'relation' => 'nullable|string|max:40',
        ]);
        $data['phone'] = ! empty($data['phone']) ? Phone::normalize($data['phone']) : null;

        return $this->withPassword($student, $this->accounts->addGuardian($student, [...$data, 'consent' => $request->boolean('consent')]));
    }

    public function access(Request $request, StudentGuardian $guardian)
    {
        $this->accounts->setAccess($guardian, $request->boolean('granted'));

        return back()->with('success', 'Accès du parent enregistré.');
    }

    /** The password goes through the session once; it is never stored in clear nor logged. */
    private function withPassword(Student $student, array $account)
    {
        $redirect = redirect()->route('students.show', $student);

        return $account['password'] === null
            ? $redirect->with('success', 'Parent rattaché. Il garde son mot de passe actuel.')
            : $redirect->with('credentials', $account);
    }
}
