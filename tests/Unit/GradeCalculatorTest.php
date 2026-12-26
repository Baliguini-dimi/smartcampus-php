<?php

namespace Tests\Unit;

use App\Enums\Decision;
use App\Models\School;
use App\Services\Grading\GradeCalculator;
use App\Support\Money;
use App\Support\Score;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GradeCalculatorTest extends TestCase
{
    private function calculator(array $rules = []): GradeCalculator
    {
        return new GradeCalculator(array_replace(School::RULES, $rules));
    }

    private function marks(?int $continuous, ?int $exam, ?int $resit = null): array
    {
        $marks = [['type' => 'continuous', 'weight' => 40, 'score' => $continuous], ['type' => 'exam', 'weight' => 60, 'score' => $exam]];

        return $resit === null ? $marks : [...$marks, ['type' => 'resit', 'weight' => 60, 'score' => $resit]];
    }

    private function unit(int $credits, array ...$subjects): array
    {
        return ['code' => 'UE', 'name' => 'UE', 'category' => 'major', 'credits' => $credits, 'subjects' => array_map(
            fn ($subject) => ['code' => 'M', 'name' => 'M', 'coefficient' => $subject[0], 'marks' => $subject[1]], $subjects)];
    }

    public static function scores(): array
    {
        return [['12,5', 1250], ['12.75', 1275], ['0', 0], ['20', 2000], ['20,01', null], ['21', null], ['-1', null], ['', null], ['12,345', null], ['abc', null], [' 9,9 ', 990]];
    }

    #[DataProvider('scores')]
    public function test_it_reads_scores(string $text, ?int $expected): void
    {
        $this->assertSame($expected, Score::parse($text));
    }

    public function test_it_rounds_half_up(): void
    {
        $this->assertSame(1000, Score::average([[999, 1], [1000, 1]]));
        $this->assertSame(999, Score::average([[999, 2], [1000, 1]]));
        $this->assertNull(Score::average([]));
    }

    public function test_a_missing_mark_leaves_the_subject_incomplete(): void
    {
        $this->assertNull($this->calculator()->subject($this->marks(1200, null)));
        $this->assertNull($this->calculator()->subject([]));
        $this->assertSame(0, $this->calculator()->subject($this->marks(0, 0)));
    }

    public function test_the_second_session_replaces_the_exam_only(): void
    {
        $this->assertSame(1080, $this->calculator()->subject($this->marks(900, 600, 1200)));
        $this->assertSame(720, $this->calculator()->subject($this->marks(900, 600, 200)));
        $this->assertSame(480, $this->calculator(['resit_keeps' => 'last'])->subject($this->marks(900, 600, 200)));
    }

    public function test_exactly_ten_is_acquired_and_just_below_is_not(): void
    {
        $this->assertSame(Decision::Validated, $this->calculator()->semester([$this->unit(30, [1, $this->marks(1000, 1000)])])['decision']);
        $result = $this->calculator()->semester([$this->unit(30, [1, $this->marks(999, 999)])]);
        $this->assertSame([Decision::Resit, 0, null], [$result['decision'], $result['credits'], $result['mention']]);
        $this->assertTrue($result['units'][0]['subjects'][0]['resit']);
    }

    public function test_units_compensate_each_other_unless_the_school_refuses(): void
    {
        $units = [$this->unit(10, [1, $this->marks(1400, 1400)]), $this->unit(10, [1, $this->marks(700, 700)])];
        $with = $this->calculator()->semester($units);
        $this->assertSame([1050, 20, 'compensated', 'Passable'], [$with['average'], $with['credits'], $with['units'][1]['status'], $with['mention']]);
        $without = $this->calculator(['compensate_units' => false])->semester($units);
        $this->assertSame([1050, 10, Decision::Resit], [$without['average'], $without['credits'], $without['decision']]);
    }

    public function test_a_major_unit_never_compensates_a_minor_one(): void
    {
        $minor = ['category' => 'minor'] + $this->unit(10, [1, $this->marks(900, 900)]);
        $result = $this->calculator()->semester([$this->unit(20, [1, $this->marks(1600, 1600)]), $minor]);
        $this->assertSame([1367, 20, Decision::Resit], [$result['average'], $result['credits'], $result['decision']]);
    }

    public function test_the_bts_has_neither_credits_nor_compensation(): void
    {
        $units = [$this->unit(0, [3, $this->marks(1200, 1200)]), $this->unit(0, [1, $this->marks(600, 600)])];
        $result = $this->calculator()->internal($units);
        $this->assertSame([1050, 0, Decision::Validated, 'failed'], [$result['average'], $result['credits_total'], $result['decision'], $result['units'][1]['status']]);
        $this->assertSame(Decision::Insufficient, $this->calculator()->internal([$units[1]])['decision']);
    }

    public function test_a_unit_is_compensated_from_the_floor_only(): void
    {
        $credits = fn (int $mark) => $this->calculator()->semester([$this->unit(20, [1, $this->marks(1600, 1600)]), $this->unit(10, [1, $this->marks($mark, $mark)])])['credits'];
        $this->assertSame([30, 20], [$credits(500), $credits(499)]);
    }

    public function test_an_eliminatory_mark_blocks_the_unit_and_its_compensation(): void
    {
        $units = [$this->unit(20, [1, $this->marks(1600, 1600)]), $this->unit(10, [3, $this->marks(1400, 1400)], [1, $this->marks(400, 400)])];
        $result = $this->calculator(['floor_mark' => 500])->semester($units);
        $this->assertSame(['failed', 20], [$result['units'][1]['status'], $result['credits']]);
        $this->assertFalse($result['units'][1]['subjects'][0]['resit']);
        $this->assertTrue($result['units'][1]['subjects'][1]['resit']);
    }

    public function test_an_incomplete_semester_has_no_average(): void
    {
        $result = $this->calculator()->semester([$this->unit(20, [1, $this->marks(1500, 1500)]), $this->unit(10, [1, $this->marks(1500, null)])]);
        $this->assertSame([null, Decision::Incomplete, null], [$result['average'], $result['decision'], $result['mention']]);
        $this->assertSame(Decision::Incomplete, $this->calculator()->semester([])['decision']);
    }

    public function test_mentions_start_at_their_exact_mark(): void
    {
        $labels = array_map(fn ($mark) => $this->calculator()->mention($mark), [999, 1000, 1199, 1200, 1400, 1599, 1600]);
        $this->assertSame([null, 'Passable', 'Passable', 'Assez bien', 'Bien', 'Bien', 'Très bien'], $labels);
    }

    public function test_the_last_instalment_takes_the_remainder(): void
    {
        $this->assertSame([166666, 166666, 166668], Money::split(500000, 3));
    }
}
