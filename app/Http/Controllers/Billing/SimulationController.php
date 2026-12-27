<?php

namespace App\Http\Controllers\Billing;

use App\Enums\SubscriptionPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use App\Services\Billing\PaymentGateway;
use App\Services\Billing\SimulatedGateway;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Stands where the page of the payment provider will be. */
class SimulationController extends Controller
{
    public function __construct(private PaymentGateway $gateway) {}

    public function show(SubscriptionPayment $payment)
    {
        $this->simulated();

        // Someone going back in the browser after the payment.
        if ($payment->status !== SubscriptionPaymentStatus::Pending) {
            return redirect()->route('billing.index');
        }

        return view('billing.simulation', ['payment' => $payment->load('invoice')]);
    }

    public function play(Request $request, SubscriptionPayment $payment)
    {
        $gateway = $this->simulated();
        $data = $request->validate(['outcome' => ['required', Rule::in(SimulatedGateway::OUTCOMES)]]);
        $gateway->play($payment->provider_token, $data['outcome']);

        return redirect()->route('billing.return', ['reference' => $payment->reference]);
    }

    private function simulated(): SimulatedGateway
    {
        abort_unless($this->gateway instanceof SimulatedGateway && $this->gateway->isReady(), 404);

        return $this->gateway;
    }
}
