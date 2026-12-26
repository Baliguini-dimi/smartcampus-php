<?php

namespace App\Http\Controllers\Schooling;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Student;
use App\Models\StudentFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Papers of a student, on the private disk. They are only read through this controller. */
class StudentFileController extends Controller
{
    public const KINDS = [
        'birth_certificate' => 'Extrait de naissance',
        'id_document' => 'Pièce d’identité',
        'diploma' => 'Diplôme ou attestation',
        'transcript' => 'Relevé antérieur',
        'assignment' => 'Fiche d’affectation',
        'photo' => 'Photo d’identité',
    ];

    public function store(Request $request, Student $student)
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(self::KINDS))],
            // "mimes" reads the content of the file, not only its name. Size in kilobytes.
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        $values = ['received_at' => now()];
        $existing = $student->files()->where('kind', $data['kind'])->first();

        if ($upload = $request->file('file')) {
            // store() gives the file a random name.
            $values['path'] = $upload->store("schools/{$student->school_id}/students/{$student->id}", 'local');
            $values['original_name'] = mb_substr($upload->getClientOriginalName(), 0, 255);

            if ($existing?->path) {
                Storage::disk('local')->delete($existing->path);
            }
        }

        $student->files()->updateOrCreate(['kind' => $data['kind']], $values);
        ActivityLog::record('file.store', self::KINDS[$data['kind']]." reçue (dossier {$student->matricule}).");

        return back()->with('success', 'Pièce enregistrée.');
    }

    public function download(StudentFile $file)
    {
        abort_unless($file->path && Storage::disk('local')->exists($file->path), 404);
        $file->load('student');
        ActivityLog::record('file.view', (self::KINDS[$file->kind] ?? $file->kind)." consultée (dossier {$file->student->matricule}).");
        $name = $file->kind.'-'.$file->student->matricule.'.'.pathinfo($file->path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($file->path, $name, ['Cache-Control' => 'no-store']);
    }
}
