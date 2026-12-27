<?php

namespace App\Services\Billing;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/** https://paystack.com/docs/api/transaction and https://paystack.com/docs/payments/webhooks */
class PaystackGateway implements PaymentGateway
{
    public const CHECKOUT = 'https://checkout.paystack.com';

    private const API = 'https://api.paystack.co';

    private const CURRENCY = 'XOF';

    /** Seconds between the signature and now. Paystack signs again each time it resends. */
    private const TOLERANCE = 300;

    public function name(): string
    {
        return 'Paystack';
    }

    public function methods(): array
    {
        return [];
    }

    public function maximum(): ?int
    {
        return null;
    }

    /** Test keys are refused in production: a fake card would open a real school. */
    public function isReady(): bool
    {
        return $this->key() !== '' && ! (app()->isProduction() && $this->isTest());
    }

    public function isTest(): bool
    {
        return ! str_starts_with($this->key(), 'sk_live_');
    }

    public function open(string $reference, int $amount, string $email, string $returnUrl, ?string $method = null): array
    {
        $answer = $this->ask(fn (PendingRequest $http) => $http->post('/transaction/initialize', [
            'reference' => $reference,
            // Paystack wants XOF times 100, although the franc has no cents.
            'amount' => (string) ($amount * 100),
            'currency' => self::CURRENCY,
            'email' => $email,
            'callback_url' => $returnUrl,
            'channels' => ['mobile_money', 'card'],
        ]));
        $url = (string) $answer->json('data.authorization_url');

        if (! $answer->successful() || ! str_starts_with($url, self::CHECKOUT.'/')) {
            throw new GatewayUnavailable('Paystack refused to open a payment: HTTP '.$answer->status());
        }

        return ['url' => $url, 'token' => null];
    }

    public function find(string $reference, ?string $token): GatewayPayment
    {
        $answer = $this->ask(fn (PendingRequest $http) => $http->get('/transaction/verify/'.rawurlencode($reference)));

        // The person left before the payment page opened.
        if (in_array($answer->status(), [400, 404], true)) {
            return new GatewayPayment(isPaid: false);
        }

        if (! $answer->successful() || $answer->json('data.reference') !== $reference) {
            throw new GatewayUnavailable('Paystack gave no usable answer: HTTP '.$answer->status());
        }

        $data = $answer->json('data');
        $amount = (int) ($data['amount'] ?? 0);

        return new GatewayPayment(
            isPaid: ($data['status'] ?? null) === 'success' && ($data['domain'] ?? null) === ($this->isTest() ? 'test' : 'live'),
            amount: $amount % 100 === 0 ? intdiv($amount, 100) : null,
            currency: $data['currency'] ?? null,
            id: isset($data['id']) ? (string) $data['id'] : null,
            channel: isset($data['channel']) ? mb_substr((string) $data['channel'], 0, 40) : null,
            paidAt: isset($data['paid_at']) ? Carbon::parse($data['paid_at'])->setTimezone(config('app.timezone')) : null,
        );
    }

    public function hasValidSignature(Request $request): bool
    {
        $body = $request->getContent();

        if ($secret = (string) config('services.paystack.webhook_secret')) {
            return $this->matchesSigningSecret((string) $request->header('Paystack-Signature'), $body, $secret);
        }

        // Older header, still sent while the account has no signing secret.
        return hash_equals(hash_hmac('sha512', $body, $this->key()), (string) $request->header('X-Paystack-Signature'));
    }

    public function paidReference(Request $request): ?string
    {
        $reference = $request->json('data.reference');

        return $request->json('event') === 'charge.success' && is_string($reference) ? $reference : null;
    }

    /** Header: t=1760270400,v1=key:signature, with one v1 per active secret. */
    private function matchesSigningSecret(string $header, string $body, string $secret): bool
    {
        preg_match_all('/(?:^|,)\s*t=(\d{1,12})(?=,|$)/', $header, $times);
        preg_match_all('/(?:^|,)\s*v1=[^:,]+:([0-9a-f]{128})(?=,|$)/', $header, $signatures);

        if (count($times[1]) !== 1 || abs(now()->getTimestamp() - (int) $times[1][0]) > self::TOLERANCE) {
            return false;
        }

        $expected = hash_hmac('sha512', $times[1][0].'.'.$body, $secret);

        return collect($signatures[1])->contains(fn (string $signature) => hash_equals($expected, $signature));
    }

    /** @param callable(PendingRequest): Response $call */
    private function ask(callable $call): Response
    {
        if (! $this->isReady()) {
            throw new GatewayUnavailable('Paystack is not set up.');
        }

        try {
            return $call(Http::baseUrl(self::API)->withToken($this->key())->acceptJson()->connectTimeout(5)->timeout(15));
        } catch (ConnectionException $exception) {
            throw new GatewayUnavailable('Paystack cannot be reached.', previous: $exception);
        }
    }

    private function key(): string
    {
        return (string) config('services.paystack.secret_key');
    }
}
