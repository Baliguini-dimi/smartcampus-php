<?php

namespace App\Services\Grading;

use App\Enums\Decision;
use App\Support\Score;

/**
 * Pure calculation, without the database. Every value is in hundredths.
 * Each printed average is rounded, and the next level starts from the printed value,
 * so a student finds the same result with the transcript in hand.
 */
class GradeCalculator
{
    /** @param  array<string, mixed>  $rules  see School::RULES */
    public function __construct(private array $rules) {}

    /**
     * @param  list<array{type:string, weight:int, score:?int}>  $marks  a null score means "still missing"
     */
    public function subject(array $marks): ?int
    {
        $first = array_values(array_filter($marks, fn ($mark) => $mark['type'] !== 'resit'));
        $resits = array_values(array_filter($marks, fn ($mark) => $mark['type'] === 'resit' && $mark['score'] !== null));

        if ($first === [] || in_array(null, array_column($first, 'score'), true)) {
            return null;
        }

        $average = $this->weighted($first);

        if ($resits === []) {
            return $average;
        }

        // The second session replaces the exam; continuous assessment stays.
        $kept = array_values(array_filter($first, fn ($mark) => $mark['type'] !== 'exam'));
        $examWeight = array_sum(array_column(array_filter($first, fn ($mark) => $mark['type'] === 'exam'), 'weight'));
        $resit = end($resits);
        $second = $this->weighted([...$kept, ['weight' => $examWeight ?: $resit['weight'], 'score' => $resit['score']]]);

        return $this->rules['resit_keeps'] === 'last' ? $second : max($average, $second);
    }

    /**
     * @param  list<array{code:string, name:string, category:string, credits:int, subjects:list<array{code:string, name:string, coefficient:int, marks:array}>}>  $units
     * @return array{units:array, average:?int, credits:int, credits_total:int, decision:Decision, mention:?string}
     */
    public function semester(array $units): array
    {
        $pass = $this->rules['pass_mark'];
        $floor = $this->rules['floor_mark'];
        $complete = $units !== [];

        foreach ($units as &$unit) {
            foreach ($unit['subjects'] as &$subject) {
                $subject['average'] = $this->subject($subject['marks']);
                unset($subject['marks']);
            }
            unset($subject);

            $averages = array_column($unit['subjects'], 'average');
            $isComplete = $averages !== [] && ! in_array(null, $averages, true);
            $complete = $complete && $isComplete;
            $unit['average'] = $isComplete
                ? Score::average(array_map(fn ($subject) => [$subject['average'], $subject['coefficient']], $unit['subjects']))
                : null;
            $unit['above_floor'] = $isComplete && min($averages) >= $floor;
            $unit['status'] = $unit['average'] !== null && $unit['average'] >= $pass && $unit['above_floor'] ? 'acquired' : 'failed';
        }
        unset($unit);

        $average = $complete ? Score::average(array_map(fn ($unit) => [$unit['average'], $unit['credits']], $units)) : null;

        if ($this->rules['compensate_units']) {
            foreach ($units as &$unit) {
                if ($unit['status'] === 'failed' && $unit['above_floor'] && $unit['average'] >= $this->rules['compensation_floor']
                    && $this->categoryAverage($units, $unit['category']) >= $pass) {
                    $unit['status'] = 'compensated';
                }
            }
            unset($unit);
        }

        $total = array_sum(array_column($units, 'credits'));
        $credits = array_sum(array_column(array_filter($units, fn ($unit) => $unit['status'] !== 'failed'), 'credits'));

        // A subject is retaken when it is below the mark inside a unit that is not acquired.
        foreach ($units as &$unit) {
            foreach ($unit['subjects'] as &$subject) {
                $subject['resit'] = $unit['status'] === 'failed' && $subject['average'] !== null
                    && ($subject['average'] < $pass || $subject['average'] < $floor);
            }
            unset($subject);
        }
        unset($unit);

        return [
            'units' => $units,
            'average' => $average,
            'credits' => $credits,
            'credits_total' => $total,
            'decision' => match (true) {
                ! $complete => Decision::Incomplete,
                $credits === $total => Decision::Validated,
                default => Decision::Resit,
            },
            'mention' => $average !== null && $credits === $total ? $this->mention($average) : null,
        ];
    }

    /**
     * BTS: internal averages by coefficient, without credits nor compensation. The diploma is a national exam.
     *
     * @return array{units:array, average:?int, credits:int, credits_total:int, decision:Decision, mention:?string}
     */
    public function internal(array $units): array
    {
        $result = $this->semester($units);
        $subjects = array_merge([], ...array_column($result['units'], 'subjects'));
        $complete = $result['decision'] !== Decision::Incomplete;
        $average = $complete ? Score::average(array_map(fn ($subject) => [$subject['average'], $subject['coefficient']], $subjects)) : null;
        $passes = $average !== null && $average >= $this->rules['pass_mark'];

        foreach ($result['units'] as &$unit) {
            $unit['status'] = $unit['average'] !== null && $unit['average'] >= $this->rules['pass_mark'] ? 'acquired' : 'failed';
            $unit['credits'] = 0;

            foreach ($unit['subjects'] as &$subject) {
                $subject['resit'] = false;
            }
            unset($subject);
        }
        unset($unit);

        return [
            'units' => $result['units'],
            'average' => $average,
            'credits' => 0,
            'credits_total' => 0,
            'decision' => match (true) {
                ! $complete => Decision::Incomplete,
                $passes => Decision::Validated,
                default => Decision::Insufficient,
            },
            'mention' => $passes ? $this->mention($average) : null,
        ];
    }

    public function mention(int $average): ?string
    {
        foreach ($this->rules['mentions'] as [$from, $label]) {
            if ($average >= $from) {
                return $label;
            }
        }

        return null;
    }

    /** Average of the units of one category, null while one of them is incomplete. */
    private function categoryAverage(array $units, string $category): ?int
    {
        $same = array_filter($units, fn ($unit) => $unit['category'] === $category);

        return in_array(null, array_column($same, 'average'), true)
            ? null
            : Score::average(array_map(fn ($unit) => [$unit['average'], $unit['credits']], $same));
    }

    private function weighted(array $marks): ?int
    {
        return Score::average(array_map(fn ($mark) => [$mark['score'], $mark['weight']], $marks));
    }
}
