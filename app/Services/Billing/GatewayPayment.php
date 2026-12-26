<?php

namespace App\Services\Billing;

use Illuminate\Support\Carbon;

/** What the payment provider says about one reference. Amount in whole F CFA. */
readonly class GatewayPayment
{
    public function __construct(
        public bool $isPaid,
        public ?int $amount = null,
        public ?string $currency = null,
        public ?string $id = null,
        public ?string $channel = null,
        public ?Carbon $paidAt = null,
    ) {}
}
