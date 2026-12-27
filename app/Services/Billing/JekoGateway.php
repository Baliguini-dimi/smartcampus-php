<?php

namespace App\Services\Billing;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/** https://developer.jeko.africa/docs/payments/checkout and https://developer.jeko.africa/docs/webhooks/integration */
class JekoGateway implements PaymentGateway
{
    public const CHECKOUT = 'https://pay.jeko.africa';

    private const API = 'https://api.jeko.africa/partner_api';

    private const CURRENCY = 'XOF';

    public function name(): string
    {
        return 'Jèko';
    }

    public function isReady(): bool
    {
        return $this->setting('key') !== '' && $this->setting('key_id') !== '' && $this->setting('store_id') !== '';
    }

    /** Jèko has no test mode: every payment moves real money. */
    public function isTest(): bool
    {
        return false;
    }

    public function methods(): array
    {
        return ['wave' => 'Wave', 'orange' => 'Orange Money', 'mtn' => 'MTN MoMo', 'moov' => 'Moov Money'];
    }

    public function maximum(): int
    {
        return 2_000_000;
    }

    public function open(string $reference, int $amount, string $email, string $returnUrl, ?string $method = null): array
    {
        $page = $returnUrl.'?reference='.rawurlencode($reference);
        $answer = $this->ask(fn (PendingRequest $http) => $http->post('/payment_requests', [
            'storeId' => $this->setting('store_id'),
            // Jèko wants hundredths, although the franc has none.
            'amountCents' => $amount * 100,
            'currency' => self::CURRENCY,
            'reference' => $reference,
            'paymentDetails' => [
                'type' => 'redirect',
                'data' => ['paymentMethod' => $method, 'successUrl' => $page, 'errorUrl' => $page],
            ],
        ]));
        [$url, $token] = [$answer->json('redirectUrl'), $answer->json('id')];

        if (! $answer->successful() || ! is_string($url) || ! str_starts_with($url, self::CHECKOUT.'/') || ! is_string($token) || $token === '') {
            // The reason matters here: a monthly limit is lifted in the Jèko account, not in the code.
            throw new GatewayUnavailable('Jèko refused to open a payment: HTTP '.$answer->status().' '.mb_substr($answer->body(), 0, 300));
        }

        return ['url' => $url, 'token' => $token];
    }

    public function find(string $reference, ?string $token): GatewayPayment
    {
        // Without a token the payment page never opened, so nobody could pay on it.
        if ($token === null) {
            return new GatewayPayment(isPaid: false);
        }

        $answer = $this->ask(fn (PendingRequest $http) => $http->get('/payment_requests/'.rawurlencode($token)));

        if (! $answer->successful() || $answer->json('reference') !== $reference || $answer->json('storeId') !== $this->setting('store_id')) {
            throw new GatewayUnavailable('Jèko gave no usable answer: HTTP '.$answer->status());
        }

        $cents = $answer->json('transaction.amount.amount');
        $id = $answer->json('transaction.id');

        return new GatewayPayment(
            isPaid: $answer->json('status') === 'success',
            amount: is_numeric($cents) && $cents % 100 === 0 ? intdiv((int) $cents, 100) : null,
            currency: $answer->json('transaction.amount.currency'),
            id: is_string($id) ? $id : $token,
            channel: mb_substr((string) $answer->json('paymentMethod'), 0, 40) ?: null,
            // Jèko gives a date without its time zone: the moment of our check is used instead.
        );
    }

    public function hasValidSignature(Request $request): bool
    {
        $secret = $this->setting('webhook_secret');

        return $secret !== ''
            && hash_equals(hash_hmac('sha256', $request->getContent(), $secret), (string) $request->header('Jeko-Signature'));
    }

    public function paidReference(Request $request): ?string
    {
        $reference = $request->json('transactionDetails.reference');

        return $request->header('Jeko-Event') === 'TRANSACTION_COMPLETED' && $request->json('status') === 'success' && is_string($reference)
            ? $reference : null;
    }

    /** @param callable(PendingRequest): Response $call */
    private function ask(callable $call): Response
    {
        if (! $this->isReady()) {
            throw new GatewayUnavailable('Jèko is not set up.');
        }

        try {
            return $call(Http::baseUrl(self::API)->acceptJson()->connectTimeout(5)->timeout(15)
                ->withHeaders(['X-API-KEY' => $this->setting('key'), 'X-API-KEY-ID' => $this->setting('key_id')]));
        } catch (ConnectionException $exception) {
            throw new GatewayUnavailable('Jèko cannot be reached.', previous: $exception);
        }
    }

    private function setting(string $name): string
    {
        return (string) config("services.jeko.$name");
    }
}
