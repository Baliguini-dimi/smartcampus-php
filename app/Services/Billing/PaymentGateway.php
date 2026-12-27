<?php

namespace App\Services\Billing;

use Illuminate\Http\Request;

/** A payment provider, chosen by billing.provider. Another one only has to answer these questions. */
interface PaymentGateway
{
    public function name(): string;

    public function isReady(): bool;

    public function isTest(): bool;

    /** @return array<string, string> choices to offer before leaving, empty when the provider asks on its own page */
    public function methods(): array;

    /** Largest single payment in F CFA, null when there is none. */
    public function maximum(): ?int;

    /** @return array{url: string, token: ?string} page where the person pays, and what finds the payment again */
    public function open(string $reference, int $amount, string $email, string $returnUrl, ?string $method = null): array;

    /** The only source of truth: neither a return page nor a message proves a payment. */
    public function find(string $reference, ?string $token): GatewayPayment;

    public function hasValidSignature(Request $request): bool;

    /** @return string|null reference of a successful payment, null for any other message */
    public function paidReference(Request $request): ?string;
}
