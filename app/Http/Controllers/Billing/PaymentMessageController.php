<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use App\Services\Billing\GatewayUnavailable;
use App\Services\Billing\PaymentGateway;
use App\Services\Billing\SubscriptionService;
use App\Support\CurrentSchool;
use Illuminate\Http\Request;

/**
 * Messages of the payment provider: no session, no account. The signature opens the door,
 * then the provider is asked again before anything is counted.
 */
class PaymentMessageController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $gateway, SubscriptionService $subscriptions, CurrentSchool $current)
    {
        abort_unless($gateway->isReady(), 404);
        abort_unless($gateway->hasValidSignature($request), 401);

        $reference = $gateway->paidReference($request);
        $payment = $reference === null ? null
            : SubscriptionPayment::withoutGlobalScope('school')->with('school')->where('reference', $reference)->first();

        if ($payment) {
            try {
                $current->during($payment->school, fn () => $subscriptions->confirm($payment));
            } catch (GatewayUnavailable $exception) {
                report($exception);
                // Not a success: the provider sends the message again later.
                abort(503);
            }
        }

        return response()->noContent(200);
    }
}
