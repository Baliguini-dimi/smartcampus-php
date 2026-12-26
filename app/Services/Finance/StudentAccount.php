<?php

namespace App\Services\Finance;

use App\Models\Enrolment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/** What one enrolment owes, and the search that leads to it. */
class StudentAccount
{
    public const SEARCH_LIMIT = 20;

    /**
     * Enrolments of the current year, plus older ones that still owe money.
     * Every word must be found in the last name, the first names or the matricule.
     */
    public function search(string $term): Collection
    {
        $words = preg_split('/\s+/u', trim($term), -1, PREG_SPLIT_NO_EMPTY);

        if ($words === []) {
            return new Collection;
        }

        return Enrolment::query()
            ->select('enrolments.*')
            ->selectRaw('COALESCE(d.due, 0) - COALESCE(p.paid, 0) as remaining_amount')
            ->leftJoinSub(Balances::due(), 'd', 'd.enrolment_id', '=', 'enrolments.id')
            ->leftJoinSub(Balances::paid(), 'p', 'p.enrolment_id', '=', 'enrolments.id')
            ->whereHas('student', fn (Builder $query) => $this->matching($query, $words))
            ->where(fn (Builder $query) => $query
                ->whereHas('academicYear', fn ($year) => $year->where('is_current', true))
                ->orWhereRaw('COALESCE(d.due, 0) > COALESCE(p.paid, 0)'))
            ->with(['student', 'level.program', 'academicYear'])
            ->orderBy(Student::select('last_name')->whereColumn('students.id', 'enrolments.student_id'))
            ->orderBy('enrolments.id')
            ->limit(self::SEARCH_LIMIT)
            ->get();
    }

    /**
     * Payments settle the instalments in date order.
     *
     * @return array{instalments: list<array{label:string, due_on:Carbon, amount:int, remaining:int, late:bool}>, due:int, paid:int, balance:int, overdue:int, next:int}
     */
    public function situation(Enrolment $enrolment): array
    {
        $enrolment->loadMissing(['instalments', 'payments']);
        $left = $enrolment->paid();
        $lines = [];

        foreach ($enrolment->instalments->sortBy([['due_on', 'asc'], ['id', 'asc']]) as $instalment) {
            $covered = min($left, $instalment->amount);
            $left -= $covered;
            $remaining = $instalment->amount - $covered;
            $lines[] = [
                'label' => $instalment->label, 'due_on' => $instalment->due_on, 'amount' => $instalment->amount,
                'remaining' => $remaining, 'late' => $remaining > 0 && $instalment->due_on->lt(today()),
            ];
        }

        return [
            'instalments' => $lines,
            'due' => $enrolment->due(),
            'paid' => $enrolment->paid(),
            'balance' => max(0, $enrolment->balance()),
            'overdue' => $enrolment->overdue(),
            'next' => collect($lines)->firstWhere('remaining', '>', 0)['remaining'] ?? 0,
        ];
    }

    /** "!" is the escape character, so that % and _ typed by a person stay ordinary characters. */
    private function matching(Builder $query, array $words): void
    {
        foreach ($words as $word) {
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';
            $query->where(fn (Builder $any) => $any
                ->whereRaw("last_name LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("first_names LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("matricule LIKE ? ESCAPE '!'", [$like]));
        }
    }
}
