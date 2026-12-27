<?php

namespace App\Http\Controllers\Schooling;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Services\Schooling\StudentImport;
use App\Services\Schooling\StudentImportFile;
use App\Support\InSchool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/** The sheet itself is never stored: its rows wait encrypted, for one person, until the confirmation. */
class StudentImportController extends Controller
{
    private const MINUTES = 30;

    public function show(Request $request, StudentImport $import)
    {
        $years = AcademicYear::whereNull('closed_at')->orderByDesc('is_current')->orderByDesc('starts_on')->get();
        $waiting = $this->waiting($request);
        $year = $waiting ? $years->find($waiting['year']) : null;

        return response()->view('schooling.students.import', [
            'years' => $years->pluck('label', 'id'),
            'year' => $year,
            'fileName' => $waiting['name'] ?? null,
            'report' => $year ? $import->check($year, $waiting['rows']) : null,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function template(Request $request, StudentImportFile $file)
    {
        $data = $request->validate(['academic_year_id' => ['required', InSchool::exists('academic_years')]], [], ['academic_year_id' => 'année']);
        $path = tempnam(sys_get_temp_dir(), 'sc-import');
        $file->writeTemplate(AcademicYear::findOrFail($data['academic_year_id']), $path);

        return response()->download($path, 'modele-etudiants.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'no-store',
        ])->deleteFileAfterSend();
    }

    public function check(Request $request, StudentImportFile $file)
    {
        $data = $request->validate([
            'academic_year_id' => ['required', InSchool::exists('academic_years')],
            'file' => ['required', 'file', 'extensions:xlsx,csv', 'max:2048'],
        ], ['file.extensions' => 'Choisissez un fichier Excel (.xlsx) ou CSV (.csv).'], ['academic_year_id' => 'année', 'file' => 'fichier']);

        $year = AcademicYear::findOrFail($data['academic_year_id']);
        $year->assertOpen();
        $waiting = ['year' => $year->id, 'name' => mb_substr($data['file']->getClientOriginalName(), 0, 100), 'rows' => $file->read($data['file'])];
        Cache::put($this->key($request), Crypt::encryptString(json_encode($waiting, JSON_THROW_ON_ERROR)), now()->addMinutes(self::MINUTES));

        return redirect()->route('students.import');
    }

    public function store(Request $request, StudentImport $import)
    {
        $data = $request->validate(['fingerprint' => 'required|string|size:64', 'same_names' => 'nullable|boolean']);
        $waiting = $this->waiting($request);

        if (! $waiting) {
            return redirect()->route('students.import')->withErrors(['import' => 'Ce contrôle a expiré, ou l’import est déjà fait. Vérifiez la liste des étudiants avant d’envoyer le fichier à nouveau.']);
        }

        $year = AcademicYear::findOrFail($waiting['year']);

        if (! $request->boolean('same_names') && $import->check($year, $waiting['rows'])['warnings'] !== []) {
            return redirect()->route('students.import')->withErrors(['same_names' => 'Confirmez que ces personnes sont différentes, ou retirez-les du fichier.']);
        }

        // About 20 seconds for a full sheet. Cut short, the transaction leaves nothing behind.
        set_time_limit(120);
        $count = $import->run($year, $waiting['rows'], $request->user(), $data['fingerprint']);
        Cache::forget($this->key($request));

        return redirect()->route('students.index', ['year' => $year->id])->with('success', $count > 1 ? "$count étudiants importés." : 'Un étudiant importé.');
    }

    /** @return array{year:int, name:string, rows:list<array>}|null */
    private function waiting(Request $request): ?array
    {
        $kept = Cache::get($this->key($request));

        return $kept ? json_decode(Crypt::decryptString($kept), true, flags: JSON_THROW_ON_ERROR) : null;
    }

    private function key(Request $request): string
    {
        return "student-import:{$request->user()->school_id}:{$request->user()->id}";
    }
}
