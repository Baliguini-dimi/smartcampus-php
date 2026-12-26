<?php

namespace Tests\Feature\Finance;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Enrolment;
use App\Services\Finance\CancellationService;
use Illuminate\Validation\ValidationException;

class CancellationTest extends FinanceTestCase
{
    public function test_one_person_asks_and_another_confirms(): void
    {
        $payment = $this->pay(reference: 'WV-7');
        $this->enter($this->accountant)->post(route('payments.cancel', $payment), ['reason' => 'Mauvais étudiant'])
            ->assertSessionHasNoErrors();
        $this->assertSame(200000, $this->balance());

        $this->enter($this->director)->post(route('payments.confirm', $payment), ['decision' => 'confirm'])
            ->assertSessionHasNoErrors();

        $payment = $this->inSchool($this->school, fn () => $payment->fresh());
        $this->assertNotNull($payment->cancelled_at);
        $this->assertSame($this->director->id, $payment->cancelled_by);
        $this->assertSame('WV-7', $payment->reference);
        $this->assertSame('R-'.now()->year.'-000001', $payment->receipt_number);
        $this->assertSame(300000, $this->balance());
        $this->assertSame(1, ActivityLog::where('action', 'payment.cancel_requested')->count());
        $this->assertSame(1, ActivityLog::where('action', 'payment.cancelled')->count());

        // The transfer can now be entered on the right receipt, which takes the next number.
        $this->assertSame(2, $this->pay(reference: 'WV-7')->receipt_sequence);
    }

    public function test_nobody_answers_their_own_request(): void
    {
        $payment = $this->pay();

        $this->inSchool($this->school, function () use ($payment) {
            $service = app(CancellationService::class);
            // No role has both rights today; the rule holds even if one did.
            $this->assertFalse(Role::Director->can(Permission::CollectPayments));
            $service->request($payment, $this->director, 'Erreur de saisie');

            foreach (['confirm', 'refuse'] as $action) {
                try {
                    $service->{$action}($payment, $this->director);
                    $this->fail('Self answer accepted.');
                } catch (ValidationException) {
                }
            }
        });

        $this->assertSame(200000, $this->balance());
    }

    public function test_a_refusal_keeps_the_receipt_valid_and_leaves_a_trace(): void
    {
        $payment = $this->pay();
        $this->enter($this->accountant)->post(route('payments.cancel', $payment), ['reason' => 'Doublon supposé']);
        $this->post(route('payments.cancel', $payment), ['reason' => 'Encore une fois'])->assertSessionHasErrors('cancellation');
        $this->enter($this->director)->post(route('payments.confirm', $payment), ['decision' => 'refuse']);

        $payment = $this->inSchool($this->school, fn () => $payment->fresh());
        $this->assertNull($payment->cancelled_at);
        $this->assertNull($payment->cancel_requested_at);
        $this->assertStringContainsString('Doublon supposé', ActivityLog::where('action', 'payment.cancel_refused')->sole()->description);
        $this->post(route('payments.confirm', $payment), ['decision' => 'confirm'])->assertSessionHasErrors('cancellation');
    }

    public function test_a_reason_is_required(): void
    {
        $payment = $this->pay();
        $this->enter($this->accountant)->post(route('payments.cancel', $payment), ['reason' => ''])->assertSessionHasErrors('reason');
    }

    private function balance(): int
    {
        return $this->inSchool($this->school, fn () => Enrolment::with(['instalments', 'payments'])->findOrFail($this->enrolment->id)->balance());
    }
}
