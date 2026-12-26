<?php

namespace App\Services\Billing;

use Illuminate\Container\Attributes\Bind;
use Illuminate\Http\Request;

/** A payment provider. Another one only has to answer these questions. */
#[Bind(PaystackGateway::class)]
interface PaymentGateway
{
    public function isReady(): bool;

    public function isTest(): bool;

    /** @return string address of the page where the person pays */
    public function open(string $reference, int $amount, string $email, string $returnUrl): string;

    /** The only source of truth: neither a return page nor a message proves a payment. */
    public function find(string $reference): GatewayPayment;

    public function hasValidSignature(Request $request): bool;

    /** @return string|null reference of a successful payment, null for any other message */
    public function paidReference(Request $request): ?string;
}
