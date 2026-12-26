<?php

namespace App\Http\Controllers\Grading;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Services\Grading\RecordService;
use Illuminate\Http\Request;

/** A parent reads the file of the children who allowed it, and nothing else. */
class ChildController extends Controller
{
    public const TABS = ['notes' => 'Notes', 'absences' => 'Absences', 'frais' => 'Frais', 'documents' => 'Documents'];

    public function index(Request $request)
    {
        $links = StudentGuardian::where('user_id', $request->user()->id)->whereNotNull('granted_at')->with('student')->get();

        return view('record.children.index', compact('links'));
    }

    public function show(Request $request, Student $student, RecordService $records)
    {
        abort_unless($student->guardians()->where('user_id', $request->user()->id)->whereNotNull('granted_at')->exists(), 403, 'Cet accès n’est pas ouvert.');
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? $request->query('tab') : 'notes';

        $data = match ($tab) {
            'notes' => $records->grades($student),
            'absences' => ['absences' => $records->absences($student)],
            'frais' => ['enrolments' => $records->fees($student)],
            'documents' => ['documents' => $records->documents($student)],
        };

        return view('record.children.show', ['student' => $student, 'tab' => $tab, 'tabs' => self::TABS] + $data);
    }
}
