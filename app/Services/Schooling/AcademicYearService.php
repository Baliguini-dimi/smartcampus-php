<?php

namespace App\Services\Schooling;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Semester;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicYearService
{
    /** Creates the year with two semesters. The first year of a school becomes the current one. */
    public function create(array $data): AcademicYear
    {
        return DB::transaction(function () use ($data) {
            $year = AcademicYear::create([...$data, 'is_current' => ! AcademicYear::where('is_current', true)->exists()]);
            $middle = $year->starts_on->addDays(intdiv((int) $year->starts_on->diffInDays($year->ends_on), 2));
            $year->semesters()->create(['number' => 1, 'starts_on' => $year->starts_on, 'ends_on' => $middle]);
            $year->semesters()->create(['number' => 2, 'starts_on' => $middle->addDay(), 'ends_on' => $year->ends_on]);
            ActivityLog::record('year.create', "Année {$year->label} créée.");

            return $year;
        });
    }

    public function updateSemester(Semester $semester, array $data): void
    {
        $semester->assertOpen();
        $year = $semester->academicYear;

        if ($data['starts_on'] < $year->starts_on->toDateString() || $data['ends_on'] > $year->ends_on->toDateString()) {
            throw ValidationException::withMessages(['starts_on' => 'Le semestre doit rester dans les dates de l’année.']);
        }

        $semester->update($data);
    }

    public function makeCurrent(AcademicYear $year): void
    {
        $year->assertOpen();

        DB::transaction(function () use ($year) {
            AcademicYear::where('is_current', true)->update(['is_current' => false]);
            $year->update(['is_current' => true]);
            ActivityLog::record('year.current', "Année {$year->label} définie comme année courante.");
        });
    }

    public function close(AcademicYear $year): void
    {
        $year->assertOpen();

        DB::transaction(function () use ($year) {
            $year->semesters()->whereNull('closed_at')->update(['closed_at' => now()]);
            $year->update(['closed_at' => now()]);
            ActivityLog::record('year.close', "Année {$year->label} clôturée.");
        });
    }
}
