<?php

namespace Tests\Feature\Finance;

use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\Instalment;
use App\Models\Level;
use App\Models\PaymentReminder;
use App\Services\Finance\ArrearsService;
use App\Services\Finance\FinanceStats;
use App\Services\Finance\ReminderService;
use Illuminate\Support\Facades\DB;

class ArrearsTest extends FinanceTestCase
{
    public function test_late_amounts_are_sorted_by_delay_and_filtered(): void
    {
        $older = $this->createStudent($this->school, 'Bamba');
        $olderEnrolment = $this->owe($this->school, $older);
        $this->inSchool($this->school, fn () => Instalment::create([
            'enrolment_id' => $olderEnrolment->id, 'label' => 'Inscription', 'amount' => 25000, 'due_on' => today()->subDays(60),
        ]));
        $upToDate = $this->createStudent($this->school, 'Yao');
        $this->pay(enrolment: $this->owe($this->school, $upToDate));
        $this->pay(40000);

        $this->inSchool($this->school, function () {
            $rows = app(ArrearsService::class)->page();

            $this->assertSame(['Bamba', 'Kouassi'], $rows->pluck('student.last_name')->all());
            $this->assertSame([125000, 60000], $rows->map(fn ($row) => (int) $row->overdue_amount)->all());
            $this->assertStringStartsWith(today()->subDays(60)->toDateString(), $rows->first()->late_since);
            $this->assertSame(['count' => 2, 'amount' => 185000], app(ArrearsService::class)->total());

            $year = AcademicYear::firstOrFail()->id;
            $this->assertSame(2, app(ArrearsService::class)->page(academicYearId: $year)->total());
            $this->assertSame(['count' => 0, 'amount' => 0], app(ArrearsService::class)->total(academicYearId: $year + 999));

            $level = Level::firstOrFail();
            $this->assertSame(2, app(ArrearsService::class)->page(programId: $level->program_id, levelId: $level->id)->total());
            $this->assertSame(0, app(ArrearsService::class)->page(levelId: $level->id + 999)->total());
        });
    }

    public function test_the_list_does_not_query_once_per_student(): void
    {
        $count = function (): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get(route('arrears.index'))->assertOk();

            return count(DB::getQueryLog());
        };
        $this->enter($this->accountant);
        // The first request of a test also loads the account.
        $count();
        $before = $count();

        foreach (['Bamba', 'Yao', 'Toure'] as $name) {
            $this->owe($this->school, $this->createStudent($this->school, $name));
        }

        $this->assertSame($before, $count());
    }

    public function test_a_reminder_is_traced_and_links_to_whatsapp(): void
    {
        $this->inSchool($this->school, fn () => $this->student->update(['phone' => '07 00 00 00 00']));
        $this->enter($this->accountant);

        $response = $this->post(route('reminders.store'), ['enrolment_id' => $this->enrolment->id]);

        $reminder = $this->inSchool($this->school, fn () => PaymentReminder::sole());
        $response->assertRedirect(route('reminders.show', $reminder));
        $this->assertSame(100000, $reminder->amount_due);
        $this->assertSame($this->accountant->id, $reminder->user_id);
        $this->get(route('reminders.show', $reminder))->assertSee('https://wa.me/2250700000000?text=Bonjour', false);
    }

    public function test_no_reminder_without_a_delay_or_a_number(): void
    {
        $this->enter($this->accountant);
        $this->post(route('reminders.store'), ['enrolment_id' => $this->enrolment->id])->assertSessionHasErrors('reminder');

        $this->inSchool($this->school, fn () => $this->student->update(['emergency_phone' => '+225 01 00 00 00 00', 'birth_date' => today()->subYears(17)]));
        $this->pay(100000, PaymentMethod::Mtn);
        $this->enter($this->accountant)->post(route('reminders.store'), ['enrolment_id' => $this->enrolment->id])
            ->assertSessionHasErrors('reminder');
    }

    public function test_the_debt_of_an_adult_is_never_told_to_the_contact(): void
    {
        $service = app(ReminderService::class);
        $this->student->forceFill(['phone' => null, 'emergency_phone' => '+225 01 00 00 00 00']);

        $this->assertNull($service->phoneOf($this->student->forceFill(['birth_date' => today()->subYears(18)])));
        $this->assertNull($service->phoneOf($this->student->forceFill(['birth_date' => null])));
        $this->assertSame('2250100000000', $service->phoneOf($this->student->forceFill(['birth_date' => today()->subYears(17)])));
    }

    public function test_phone_numbers_are_normalised(): void
    {
        $service = app(ReminderService::class);

        foreach (['0700000000', '+225 07 00 00 00 00', '00225 0700000000', '2250700000000'] as $phone) {
            $this->assertSame('2250700000000', $service->normalisePhone($phone));
        }

        $this->assertNull($service->normalisePhone('1234'));
        $this->assertNull($service->normalisePhone(null));
    }

    public function test_dashboard_figures(): void
    {
        $this->pay(40000);
        $this->pay(10000, PaymentMethod::Mtn);
        $cancelled = $this->pay(5000);
        $this->inSchool($this->school, fn () => $cancelled->forceFill(['cancel_requested_at' => now()])->save());

        $this->inSchool($this->school, function () use ($cancelled) {
            $stats = app(FinanceStats::class);
            $this->assertSame(1, $stats->pendingCancellations());
            $cancelled->forceFill(['cancelled_at' => now()])->save();

            $this->assertSame(0, $stats->pendingCancellations());
            $this->assertSame(
                ['expected' => 300000, 'collected' => 50000, 'remaining' => 250000, 'overdue' => 50000, 'late_students' => 1],
                $stats->totals(),
            );
            $this->assertSame($stats->totals(), $stats->totals($this->enrolment->academic_year_id));
            $this->assertSame([40000, 10000], array_column($stats->byMethod(), 'value'));
            $months = $stats->monthly(3);
            $this->assertCount(3, $months);
            $this->assertSame([0, 0, 50000], array_column($months, 'value'));
        });
    }
}
