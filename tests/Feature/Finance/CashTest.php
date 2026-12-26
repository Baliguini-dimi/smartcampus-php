<?php

namespace Tests\Feature\Finance;

use App\Enums\PaymentMethod;
use App\Models\CashSession;
use App\Services\Finance\CancellationService;
use App\Services\Finance\CashService;

class CashTest extends FinanceTestCase
{
    public function test_only_one_session_is_open_per_person(): void
    {
        $this->enter($this->accountant)->post(route('cash.open'), ['opening_amount' => '10 000'])->assertSessionHasNoErrors();
        $this->post(route('cash.open'), ['opening_amount' => '0'])->assertSessionHasErrors('opening_amount');

        $this->assertSame(1, $this->inSchool($this->school, fn () => CashSession::count()));
    }

    public function test_the_expected_amount_counts_cash_that_is_not_cancelled(): void
    {
        $this->openCash(10000);
        $this->pay(50000, PaymentMethod::Cash);
        $this->pay(20000);
        $cancelled = $this->pay(30000, PaymentMethod::Cash);
        $this->cancel($cancelled);
        $session = $this->cashSession();

        $this->assertSame(60000, $this->inSchool($this->school, fn () => app(CashService::class)->expected($session)));

        $this->enter($this->accountant);
        $close = ['session_id' => $session->id, 'counted_amount' => '59000'];
        $this->post(route('cash.close'), $close)->assertSessionHasErrors('note');
        $this->post(route('cash.close'), [...$close, 'note' => 'Monnaie manquante'])->assertSessionHasNoErrors();

        $session = $this->cashSession();
        $this->assertSame(60000, $session->expected_amount);
        $this->assertSame(59000, $session->counted_amount);
        $this->get(route('cash.index'))->assertSee('Manque 1')->assertSee('Monnaie manquante');
        $this->post(route('cash.close'), $close)->assertSessionHasErrors('counted_amount');
    }

    public function test_a_cancellation_after_closing_is_dated_and_leaves_the_closed_figures(): void
    {
        $this->openCash();
        $payment = $this->pay(50000, PaymentMethod::Cash);
        $this->enter($this->accountant)->post(route('cash.close'), ['session_id' => $this->cashSession()->id, 'counted_amount' => '50000'])
            ->assertSessionHasNoErrors();

        $this->travel(1)->days();
        $this->cancel($payment);

        $this->assertSame(50000, $this->cashSession()->expected_amount);
        $this->enter($this->director)->get(route('cash.index'))->assertSee('Annulé après clôture')->assertSee(today()->format('d/m/Y'));
    }

    private function cancel($payment): void
    {
        $this->inSchool($this->school, function () use ($payment) {
            app(CancellationService::class)->request($payment, $this->accountant, 'Erreur de saisie');
            app(CancellationService::class)->confirm($payment, $this->director);
        });
    }

    private function cashSession(): CashSession
    {
        return $this->inSchool($this->school, fn () => CashSession::sole());
    }
}
