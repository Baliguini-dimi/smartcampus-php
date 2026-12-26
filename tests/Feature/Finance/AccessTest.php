<?php

namespace Tests\Feature\Finance;

use App\Enums\Role;
use App\Models\Payment;
use App\Models\PaymentReminder;

class AccessTest extends FinanceTestCase
{
    public function test_accountant_and_director_read_every_screen(): void
    {
        $payment = $this->pay();

        foreach ([$this->accountant, $this->director] as $user) {
            $this->enter($user);

            foreach ($this->readPages($payment) as $url) {
                $this->get($url)->assertOk();
            }
        }
    }

    public function test_other_roles_are_refused_everywhere(): void
    {
        $payment = $this->pay();

        foreach ([Role::Registrar, Role::ProgramHead, Role::Teacher, Role::Student, Role::Guardian] as $role) {
            $this->enter($this->createMember($this->school, $role));

            foreach ([...$this->readPages($payment), route('payments.create', ['enrolment' => $this->enrolment->id])] as $url) {
                $this->get($url)->assertForbidden();
            }

            foreach ($this->writeRoutes($payment) as $url) {
                $this->post($url, $this->form())->assertForbidden();
            }
        }

        $this->assertSame(1, $this->inSchool($this->school, fn () => Payment::count()));
    }

    public function test_the_director_approves_but_does_not_collect(): void
    {
        $payment = $this->pay();
        $this->enter($this->director);

        $this->get(route('payments.create', ['enrolment' => $this->enrolment->id]))->assertForbidden();

        foreach (['payments.store', 'cash.open', 'cash.close', 'reminders.store'] as $name) {
            $this->post(route($name), $this->form())->assertForbidden();
        }

        $this->post(route('payments.cancel', $payment), ['reason' => 'Erreur de saisie'])->assertForbidden();
    }

    public function test_the_accountant_does_not_approve(): void
    {
        $payment = $this->pay();
        $this->enter($this->accountant)->post(route('payments.confirm', $payment), ['decision' => 'confirm'])->assertForbidden();
    }

    public function test_a_school_never_reaches_the_records_of_another(): void
    {
        $other = $this->createSchool('Deux');
        $student = $this->createStudent($other, 'Traore');
        $enrolment = $this->owe($other, $student);
        $stranger = $this->createMember($other, Role::Accountant);
        $payment = $this->pay(school: $other, enrolment: $enrolment, cashier: $stranger);
        $reminder = $this->inSchool($other, fn () => PaymentReminder::create(['enrolment_id' => $enrolment->id, 'channel' => 'whatsapp', 'amount_due' => 1]));

        $this->enter($this->accountant);
        $this->get(route('payments.show', $payment))->assertNotFound();
        $this->get(route('payments.receipt', $payment))->assertNotFound();
        $this->get(route('payments.account', $enrolment))->assertNotFound();
        $this->get(route('payments.create', ['enrolment' => $enrolment->id]))->assertNotFound();
        $this->get(route('reminders.show', $reminder))->assertNotFound();
        $this->post(route('payments.cancel', $payment), ['reason' => 'Erreur de saisie'])->assertNotFound();
        $this->post(route('payments.store'), $this->form(['enrolment_id' => $enrolment->id]))->assertSessionHasErrors('enrolment_id');
        $this->post(route('reminders.store'), ['enrolment_id' => $enrolment->id])->assertSessionHasErrors('enrolment_id');
        $this->get(route('payments.index', ['q' => 'Traore']))->assertOk()->assertDontSee('TRAORE');
        $this->get(route('arrears.index'))->assertOk()->assertDontSee('TRAORE')->assertSee('KOUASSI');

        $this->enter($this->director)->post(route('payments.confirm', $payment), ['decision' => 'confirm'])->assertNotFound();
    }

    private function readPages(Payment $payment): array
    {
        return [
            route('payments.index'), route('payments.index', ['q' => 'kou']), route('payments.account', $this->enrolment),
            route('payments.show', $payment), route('payments.receipt', $payment),
            route('payments.export', ['from' => today()->toDateString(), 'to' => today()->toDateString()]),
            route('arrears.index'), route('cash.index'),
        ];
    }

    private function writeRoutes(Payment $payment): array
    {
        return [
            route('payments.store'), route('payments.cancel', $payment), route('payments.confirm', $payment),
            route('cash.open'), route('cash.close'), route('reminders.store'),
        ];
    }
}
