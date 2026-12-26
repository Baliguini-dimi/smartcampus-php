<?php

namespace App\Http\Controllers\Grading;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Student;
use App\Services\DocumentService;
use App\Services\Grading\RecordService;
use App\Support\InSchool;
use Illuminate\Http\Request;

/** The signed-in student reads their own file. The student is never taken from the address. */
class RecordController extends Controller
{
    public function __construct(private RecordService $records) {}

    public function grades(Request $request)
    {
        $student = $this->student($request);

        return view('record.grades', ['student' => $student] + $this->records->grades($student));
    }

    public function absences(Request $request)
    {
        return view('record.absences', ['absences' => $this->records->absences($this->student($request))]);
    }

    public function fees(Request $request)
    {
        return view('record.fees', ['enrolments' => $this->records->fees($this->student($request))]);
    }

    public function documents(Request $request)
    {
        $student = $this->student($request);

        return view('record.documents', [
            'student' => $student,
            'documents' => $this->records->documents($student),
            'guardians' => $student->guardians()->with('user')->get(),
        ]);
    }

    public function certificate(Request $request, DocumentService $documents)
    {
        $document = $documents->certificate($this->student($request));

        return redirect()->route('record.documents')->with('success', "Certificat {$document->number} disponible ci-dessous.");
    }

    /** An adult student opens or closes the access of a parent. */
    public function access(Request $request)
    {
        $student = $this->student($request);
        abort_unless($student->isAdult(), 403, 'Avant 18 ans, adressez-vous à la scolarité.');
        $data = $request->validate(['guardian_id' => ['required', 'integer', InSchool::exists('student_guardians')], 'open' => ['required', 'boolean']]);

        $guardian = $student->guardians()->findOrFail($data['guardian_id']);
        $guardian->update(['granted_at' => $data['open'] ? now() : null]);
        ActivityLog::record('record.access', ($data['open'] ? 'Accès parent ouvert' : 'Accès parent fermé')." ({$student->matricule})");

        return redirect()->route('record.documents')->with('success', $data['open'] ? 'Accès ouvert.' : 'Accès fermé.');
    }

    private function student(Request $request): Student
    {
        return $request->user()->student()->first() ?? abort(404, 'Aucun dossier étudiant n’est lié à ce compte.');
    }
}
