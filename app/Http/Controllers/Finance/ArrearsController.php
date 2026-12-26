<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Level;
use App\Models\Program;
use App\Services\Finance\ArrearsService;
use App\Services\Finance\ReminderService;
use Illuminate\Http\Request;

class ArrearsController extends Controller
{
    public function __invoke(Request $request, ArrearsService $arrears, ReminderService $reminders)
    {
        // An id from another school matches nothing: every query stays inside the school.
        $programId = $request->integer('program') ?: null;
        $levelId = $request->integer('level') ?: null;
        $yearId = $request->integer('year') ?: null;
        $rows = $arrears->page($programId, $levelId, academicYearId: $yearId);

        return view('finance.arrears', [
            'rows' => $rows,
            'phones' => $rows->getCollection()->mapWithKeys(fn ($row) => [$row->id => $reminders->phoneOf($row->student) !== null])->all(),
            'total' => $arrears->total($programId, $levelId, $yearId),
            'programs' => Program::orderBy('name')->pluck('name', 'id')->all(),
            'levels' => Level::with('program')->orderBy('program_id')->orderBy('position')->get()
                ->mapWithKeys(fn (Level $level) => [$level->id => $level->program->code.' · '.$level->name])->all(),
            'years' => AcademicYear::orderByDesc('starts_on')->pluck('label', 'id')->all(),
            'yearId' => $yearId,
            'programId' => $programId,
            'levelId' => $levelId,
        ]);
    }
}
