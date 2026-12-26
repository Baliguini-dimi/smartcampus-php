<?php

namespace Tests\Feature\Finance;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Enrolment;
use App\Models\Instalment;
use App\Models\Payment;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\Finance\CashService;
use App\Services\Finance\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesSchool;
use Tests\TestCase;

/** A school with an accountant, a director and one student owing 300 000: 100 000 late, then two dates to come. */
abstract class FinanceTestCase extends TestCase
{
    use CreatesSchool, RefreshDatabase;

    protected School $school;

    protected User $accountant;

    protected User $director;

    protected Student $student;

    protected Enrolment $enrolment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = $this->createSchool('Une');
        $this->accountant = $this->createMember($this->school, Role::Accountant);
        $this->director = $this->createMember($this->school, Role::Director);
        $this->student = $this->createStudent($this->school, 'Kouassi');
        $this->enrolment = $this->owe($this->school, $this->student);
    }

    protected function owe(School $school, Student $student): Enrolment
    {
        return $this->inSchool($school, function () use ($student) {
            $enrolment = Enrolment::where('student_id', $student->id)->firstOrFail();

            foreach ([-30, 30, 90] as $index => $days) {
                Instalment::create([
                    'enrolment_id' => $enrolment->id, 'label' => 'Tranche '.($index + 1),
                    'amount' => 100000, 'due_on' => today()->addDays($days),
                ]);
            }

            return $enrolment;
        });
    }

    protected function pay(int $amount = 100000, PaymentMethod $method = PaymentMethod::Wave, ?string $reference = null, ?School $school = null, ?Enrolment $enrolment = null, ?User $cashier = null): Payment
    {
        $school ??= $this->school;
        $cashier ??= $this->accountant;
        $this->actingAs($cashier);

        return $this->inSchool($school, fn () => app(PaymentService::class)->record(
            $enrolment ?? $this->enrolment, $cashier, $amount, $method, $reference ?? 'REF-'.Str::random(8), Str::random(40),
        ));
    }

    protected function openCash(int $amount = 0): void
    {
        $this->actingAs($this->accountant);
        $this->inSchool($this->school, fn () => app(CashService::class)->open($this->accountant, $amount));
    }

    protected function form(array $overrides = []): array
    {
        return [
            'enrolment_id' => $this->enrolment->id, 'amount' => '100000', 'method' => 'wave',
            'reference' => 'WV-001', 'submission_token' => Str::random(40), ...$overrides,
        ];
    }
}
