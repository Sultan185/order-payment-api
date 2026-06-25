<?php

namespace App\Payment\Contracts;

use App\Payment\PaymentContext;
use App\Payment\PaymentResult;

interface PaymentGatewayInterface
{
    /**
     * Process a payment for the given context.
     * Should return a PaymentResult — never throw for business failures.
     * May throw GatewayException on infrastructure errors (network, auth, etc.).
     */
    public function process(PaymentContext $context): PaymentResult;

    /**
     * Unique machine-readable name used to resolve this gateway (e.g. "credit_card").
     */
    public function getName(): string;
}
