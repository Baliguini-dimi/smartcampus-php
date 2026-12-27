<?php

namespace App\Services\Billing;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Plays the part of Jèko without money, for the demo and for development.
 * Only the provider is false: everything SmartCampus checks and counts is the real code.
 */
class SimulatedGateway implements PaymentGateway
{
    public const OUTCOMES = ['paid', 'refused', 'wrong_amount'];

    public function __construct(private JekoGateway $jeko) {}

    public function name(): string
    {
        return 'Simulation';
    }

    /** A real site would open schools that paid nothing. */
    public function isReady(): bool
    {
        return config('app.demo') || ! app()->isProduction();
    }

    public function isTest(): bool
    {
        return true;
    }

    public function methods(): array
    {
        return $this->jeko->methods();
    }

    public function maximum(): ?int
    {
        return $this->jeko->maximum();
    }

    public function open(string $reference, int $amount, string $email, string $returnUrl, ?string $method = null): array
    {
        if (! $this->isReady()) {
            throw new GatewayUnavailable('The simulation is closed on a real site.');
        }

        $token = Str::random(40);
        $this->write($token, ['reference' => $reference, 'amount' => $amount, 'method' => $method, 'outcome' => null]);

        return ['url' => route('billing.simulation', $reference), 'token' => $token];
    }

    public function find(string $reference, ?string $token): GatewayPayment
    {
        $payment = $this->read($token);

        if (! $this->isReady() || ($payment['reference'] ?? null) !== $reference) {
            return new GatewayPayment(isPaid: false);
        }

        return new GatewayPayment(
            isPaid: in_array($payment['outcome'], ['paid', 'wrong_amount'], true),
            amount: $payment['outcome'] === 'wrong_amount' ? $payment['amount'] - 1 : $payment['amount'],
            currency: 'XOF',
            id: "simulation-$token",
            channel: $payment['method'],
        );
    }

    /** What the person decides on the simulated page. */
    public function play(?string $token, string $outcome): void
    {
        if ($payment = $this->read($token)) {
            $this->write($token, ['outcome' => $outcome] + $payment);
        }
    }

    /** Nobody sends messages for a simulation. */
    public function hasValidSignature(Request $request): bool
    {
        return false;
    }

    public function paidReference(Request $request): ?string
    {
        return null;
    }

    private function read(?string $token): ?array
    {
        return $token === null ? null : Cache::get("simulated-payment:$token");
    }

    private function write(string $token, array $payment): void
    {
        Cache::put("simulated-payment:$token", $payment, now()->addDays(4));
    }
}
