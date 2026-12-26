<?php

namespace App\Http\Controllers\Grading;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\IssuedDocument;
use App\Models\SemesterResult;
use App\Models\Student;
use App\Models\User;
use App\Services\DocumentService;
use App\Services\PdfService;
use App\Support\InSchool;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    public function __construct(private DocumentService $documents) {}

    public function show(Student $student)
    {
        return view('grading.documents.show', [
            'student' => $student,
            'documents' => $student->documents()->latest('id')->get(),
            'results' => $student->results()->where('is_latest', true)->with('deliberation')->latest('id')->get(),
        ]);
    }

    public function issue(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', InSchool::exists('students')],
            'kind' => ['required', Rule::in(array_keys(DocumentService::KINDS))],
            'semester_result_id' => ['required_if:kind,transcript', 'nullable', 'integer', InSchool::exists('semester_results')],
        ], attributes: ['semester_result_id' => 'résultat']);

        $student = Student::findOrFail($data['student_id']);
        $document = match ($data['kind']) {
            'transcript' => $this->documents->transcript(SemesterResult::where('student_id', $student->id)->findOrFail($data['semester_result_id'])),
            'certificate' => $this->documents->certificate($student),
            'card' => $this->documents->card($student),
        };

        return redirect()->route('documents.show', $student)->with('success', "Document {$document->number} émis.");
    }

    public function download(Request $request, IssuedDocument $document, PdfService $pdf)
    {
        $user = $request->user();

        if (! $user->hasPermission(Permission::IssueDocuments)) {
            abort_unless($this->mayRead($user, $document), 403);
            abort_if($document->revoked_at !== null, 404);
        }

        return $pdf->response($this->documents->pdf($document), $document->number);
    }

    public function revoke(IssuedDocument $document)
    {
        $this->documents->revoke($document);

        return redirect()->route('documents.show', $document->student_id)->with('success', 'Document annulé.');
    }

    private function mayRead(User $user, IssuedDocument $document): bool
    {
        $student = $document->loadMissing('student')->student;

        return ($user->hasPermission(Permission::ViewOwnRecord) && (int) $student->user_id === $user->id)
            || ($user->hasPermission(Permission::ViewChildRecord)
                && $student->guardians()->where('user_id', $user->id)->whereNotNull('granted_at')->exists());
    }
}
