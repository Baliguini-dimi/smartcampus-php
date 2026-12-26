<?php

namespace Tests\Feature\Finance;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Payment;
use Illuminate\Validation\ValidationException;
use LogicException;

class PaymentTest extends FinanceTestCase
{
    public function test_the_form_proposes_the_next_instalment_and_creates_a_receipt(): void
    {
        $this->enter($this->accountant);
        $this->get(route('payments.create', ['enrolment' => $this->enrolment->id]))
            ->assertOk()->assertSee('value="100000"', false);

        $response = $this->post(route('payments.store'), $this->form(['amount' => '150 000']));

        $payment = $this->inSchool($this->school, fn () => Payment::sole());
        $response->assertRedirect(route('payments.show', $payment));
        $this->assertSame(150000, $payment->amount);
        $this->assertSame('R-'.now()->year.'-000001', $payment->receipt_number);
        $this->assertSame(40, strlen($payment->code));
        $this->assertSame(1, ActivityLog::where('action', 'payment.create')->count());

        $this->get(route('payments.create', ['enrolment' => $this->enrolment->id]))->assertSee('value="50000"', false);
    }

    public function test_an_amount_above_the_balance_or_not_positive_is_refused(): void
    {
        $this->enter($this->accountant);

        foreach (['300001', '0', '-5', '10,5', 'abc'] as $amount) {
            $this->post(route('payments.store'), $this->form(['amount' => $amount]))->assertSessionHasErrors('amount');
        }

        $this->assertSame(0, $this->inSchool($this->school, fn () => Payment::count()));
    }

    public function test_a_reference_is_required_outside_cash_and_cannot_be_used_twice(): void
    {
        $this->enter($this->accountant);

        $this->post(route('payments.store'), $this->form(['reference' => '']))->assertSessionHasErrors('reference');
        $this->post(route('payments.store'), $this->form(['reference' => 'WV 001']))->assertSessionHasNoErrors();
        $this->post(route('payments.store'), $this->form(['reference' => 'wv001']))->assertSessionHasErrors('reference');
        // Another operator has its own numbering.
        $this->post(route('payments.store'), $this->form(['reference' => 'WV001', 'method' => 'mtn']))->assertSessionHasNoErrors();

        $this->assertSame(2, $this->inSchool($this->school, fn () => Payment::count()));
    }

    public function test_the_same_form_sent_twice_creates_one_receipt(): void
    {
        $this->enter($this->accountant);
        $form = $this->form();

        $first = $this->post(route('payments.store'), $form);
        $second = $this->post(route('payments.store'), $form);

        $payment = $this->inSchool($this->school, fn () => Payment::sole());
        $first->assertRedirect(route('payments.show', $payment));
        $second->assertRedirect(route('payments.show', $payment));

        $this->post(route('payments.store'), [...$form, 'amount' => '5000'])->assertSessionHasErrors('amount');
    }

    public function test_numbers_follow_each_other_and_each_school_has_its_own(): void
    {
        $other = $this->createSchool('Deux');
        $enrolment = $this->owe($other, $this->createStudent($other));
        $stranger = $this->createMember($other, Role::Accountant);

        $numbers = [
            $this->pay(1000)->receipt_sequence,
            $this->pay(1000, school: $other, enrolment: $enrolment, cashier: $stranger)->receipt_sequence,
            $this->pay(1000)->receipt_sequence,
            $this->pay(1000, school: $other, enrolment: $enrolment, cashier: $stranger)->receipt_sequence,
            $this->pay(1000)->receipt_sequence,
        ];

        $this->assertSame([1, 1, 2, 2, 3], $numbers);
    }

    public function test_a_refused_payment_does_not_use_a_number(): void
    {
        try {
            $this->pay(999999);
            $this->fail('Overpayment accepted.');
        } catch (ValidationException) {
        }

        $this->assertSame(1, $this->pay(1000)->receipt_sequence);
    }

    public function test_cash_needs_the_open_session_of_the_person_collecting(): void
    {
        $this->enter($this->accountant);
        $this->post(route('payments.store'), $this->form(['method' => 'cash']))->assertSessionHasErrors('method');

        $this->openCash();
        $colleague = $this->createMember($this->school, Role::Accountant);
        $this->enter($colleague)->post(route('payments.store'), $this->form(['method' => 'cash']))->assertSessionHasErrors('method');

        $this->enter($this->accountant)->post(route('payments.store'), $this->form(['method' => 'cash', 'reference' => 'ignored']))
            ->assertSessionHasNoErrors();

        $payment = $this->inSchool($this->school, fn () => Payment::sole());
        $this->assertNotNull($payment->cash_session_id);
        $this->assertNull($payment->reference);
        $this->assertSame(PaymentMethod::Cash, $payment->method);
    }

    public function test_a_receipt_is_never_deleted(): void
    {
        $payment = $this->pay();
        $this->expectException(LogicException::class);
        $this->inSchool($this->school, fn () => $payment->delete());
    }

    public function test_search_reads_names_first_names_and_matricule(): void
    {
        $this->enter($this->accountant);

        foreach (['kouas', 'Awa Kouassi', $this->student->matricule] as $term) {
            $this->get(route('payments.index', ['q' => $term]))->assertSee('Reste 300');
        }

        $this->get(route('payments.index', ['q' => '%']))->assertSee('Aucun étudiant trouvé');
    }
}
