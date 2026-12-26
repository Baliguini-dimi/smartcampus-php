<?php

namespace App\Http\Controllers\Grading;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\DocumentService;
use App\Services\Grading\RecordService;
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
            'documents' => $this->records->documents($student),
        ]);
    }

    public function certificate(Request $request, DocumentService $documents)
    {
        $document = $documents->certificate($this->student($request));

        return redirect()->route('record.documents')->with('success', "Certificat {$document->number} disponible ci-dessous.");
    }

    private function student(Request $request): Student
    {
        return $request->user()->student()->first() ?? abort(404, 'Aucun dossier étudiant n’est lié à ce compte.');
    }
}
