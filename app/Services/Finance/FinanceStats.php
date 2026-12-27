<?php

namespace App\Services\Finance;

use App\Enums\PaymentMethod;
use App\Models\Enrolment;
use App\Models\Instalment;
use App\Models\Payment;
use Illuminate\Support\Carbon;

/**
 * Read-only figures for the dashboards, inside the current school. Cancelled receipts never count.
 * The controller that shows them must check finance.view.
 */
class FinanceStats
{
    public function __construct(private ArrearsService $arrears) {}

    /**
     * Money received per month, oldest first, empty months included. Fits x-chart.
     * Money taken over from before SmartCampus has no known month, so it stays out.
     *
     * @return list<array{month:string, label:string, value:int}>
     */
    public function monthly(int $months = 12): array
    {
        $first = Carbon::today()->startOfMonth()->subMonths($months - 1);

        $totals = Payment::query()
            ->whereNull('cancelled_at')
            ->where('method', '!=', PaymentMethod::Opening->value)
            ->where('paid_at', '>=', $first)
            ->selectRaw('SUBSTR(paid_at, 1, 7) as month, SUM(amount) as total')
            ->groupByRaw('SUBSTR(paid_at, 1, 7)')
            ->toBase()
            ->pluck('total', 'month');

        return collect(range(0, $months - 1))->map(function (int $offset) use ($first, $totals) {
            $month = $first->copy()->addMonths($offset);

            return ['month' => $month->format('Y-m'), 'label' => $month->translatedFormat('M Y'), 'value' => (int) ($totals[$month->format('Y-m')] ?? 0)];
        })->all();
    }

    /**
     * Without a year, every enrolment of the school counts.
     * expected: all instalments. collected: valid receipts. overdue: late amounts.
     *
     * @return array{expected:int, collected:int, remaining:int, overdue:int, late_students:int}
     */
    public function totals(?int $academicYearId = null): array
    {
        $inYear = fn ($query) => $query->whereIn('enrolment_id', Enrolment::select('id')->where('academic_year_id', $academicYearId));

        $expected = (int) Instalment::query()->when($academicYearId, $inYear)->sum('amount');
        $collected = (int) Payment::query()->whereNull('cancelled_at')->when($academicYearId, $inYear)->sum('amount');
        $late = $this->arrears->total(academicYearId: $academicYearId);

        return [
            'expected' => $expected,
            'collected' => $collected,
            'remaining' => max(0, $expected - $collected),
            'overdue' => $late['amount'],
            'late_students' => $late['count'],
        ];
    }

    /** Money taken over is left out. @return list<array{method:string, label:string, value:int}> largest first */
    public function byMethod(?Carbon $from = null, ?Carbon $to = null): array
    {
        return Payment::query()
            ->whereNull('cancelled_at')
            ->where('method', '!=', PaymentMethod::Opening->value)
            ->when($from, fn ($query) => $query->where('paid_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($query) => $query->where('paid_at', '<=', $to->copy()->endOfDay()))
            ->selectRaw('method, SUM(amount) as total')
            ->groupBy('method')
            ->orderByDesc('total')
            ->toBase()
            ->get()
            ->map(fn ($row) => ['method' => $row->method, 'label' => PaymentMethod::from($row->method)->label(), 'value' => (int) $row->total])
            ->all();
    }

    public function pendingCancellations(): int
    {
        return Payment::whereNotNull('cancel_requested_at')->whereNull('cancelled_at')->count();
    }
}
