<?php

namespace App\Services\Finance;

use App\Models\Enrolment;
use App\Models\PaymentReminder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/** Late payers, computed by the database: instalments past their date minus valid receipts. */
class ArrearsService
{
    /**
     * Longest delay first. Each row carries overdue_amount, late_since and last_reminder_at.
     */
    public function page(?int $programId = null, ?int $levelId = null, int $perPage = 25, ?int $academicYearId = null): LengthAwarePaginator
    {
        // Date of the oldest instalment that the payments do not cover.
        $lateSince = '(SELECT MIN(i.due_on) FROM instalments i WHERE i.enrolment_id = enrolments.id AND i.due_on < ?
            AND (SELECT SUM(x.amount) FROM instalments x WHERE x.enrolment_id = i.enrolment_id
                 AND (x.due_on < i.due_on OR (x.due_on = i.due_on AND x.id <= i.id))) > COALESCE(p.paid, 0)) as late_since';

        return $this->late($programId, $levelId, $academicYearId)
            ->select('enrolments.*')
            ->selectRaw('d.due - COALESCE(p.paid, 0) as overdue_amount')
            ->selectRaw($lateSince, [today()->toDateString()])
            ->addSelect(['last_reminder_at' => PaymentReminder::selectRaw('MAX(created_at)')->whereColumn('enrolment_id', 'enrolments.id')])
            ->with(['student', 'level.program', 'academicYear'])
            ->orderBy('late_since')->orderByDesc('overdue_amount')->orderBy('enrolments.id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array{count:int, amount:int} */
    public function total(?int $programId = null, ?int $levelId = null, ?int $academicYearId = null): array
    {
        $rows = $this->late($programId, $levelId, $academicYearId)
            ->selectRaw('d.due - COALESCE(p.paid, 0) as overdue_amount');

        $total = DB::query()->fromSub($rows->toBase(), 'late')
            ->selectRaw('COUNT(*) as students, COALESCE(SUM(overdue_amount), 0) as amount')
            ->first();

        return ['count' => (int) $total->students, 'amount' => (int) $total->amount];
    }

    private function late(?int $programId, ?int $levelId, ?int $academicYearId): Builder
    {
        return Enrolment::query()
            ->joinSub(Balances::due(before: today()->toDateString()), 'd', 'd.enrolment_id', '=', 'enrolments.id')
            ->leftJoinSub(Balances::paid(), 'p', 'p.enrolment_id', '=', 'enrolments.id')
            ->whereRaw('d.due > COALESCE(p.paid, 0)')
            ->when($academicYearId, fn ($query) => $query->where('academic_year_id', $academicYearId))
            ->when($levelId, fn ($query) => $query->where('level_id', $levelId))
            ->when($programId, fn ($query) => $query->whereHas('level', fn ($level) => $level->where('program_id', $programId)));
    }
}
