<?php

namespace App\Services\Billing;

use RuntimeException;

/** The provider did not give a usable answer: nothing is known about the payment yet. */
class GatewayUnavailable extends RuntimeException {}
