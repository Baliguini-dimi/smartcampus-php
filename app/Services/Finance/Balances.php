<?php

namespace App\Services\Finance;

use App\Models\Instalment;
use App\Models\Payment;
use Illuminate\Database\Query\Builder;

/** Totals per enrolment, to join in SQL. The school filter of each model is included. */
class Balances
{
    /** Columns: enrolment_id, due. */
    public static function due(?string $before = null): Builder
    {
        return Instalment::query()
            ->selectRaw('enrolment_id, SUM(amount) as due')
            ->when($before, fn ($query) => $query->where('due_on', '<', $before))
            ->groupBy('enrolment_id')
            ->toBase();
    }

    /** Columns: enrolment_id, paid. Cancelled receipts do not count. */
    public static function paid(): Builder
    {
        return Payment::query()
            ->selectRaw('enrolment_id, SUM(amount) as paid')
            ->whereNull('cancelled_at')
            ->groupBy('enrolment_id')
            ->toBase();
    }
}
