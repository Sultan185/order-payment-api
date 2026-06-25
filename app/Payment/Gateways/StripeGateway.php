<?php

namespace App\Payment\Gateways;

use App\Exceptions\GatewayException;
use App\Payment\Contracts\PaymentGatewayInterface;
use App\Payment\PaymentContext;
use App\Payment\PaymentResult;
use Illuminate\Support\Str;

class StripeGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $secretKey,
        private readonly string $webhookSecret,
    ) {}

    public function process(PaymentContext $context): PaymentResult
    {
        if (empty($this->secretKey) || empty($this->webhookSecret)) {
            throw new GatewayException('Stripe gateway credentials are not configured.');
        }

        // Simulated gateway call — replace with Stripe SDK integration
        $simulatedSuccess = rand(1, 10) <= 9;

        if (! $simulatedSuccess) {
            return PaymentResult::failure('Stripe charge failed.', [
                'gateway' => $this->getName(),
                'code'    => 'STRIPE_CHARGE_FAILED',
            ]);
        }

        $reference = 'ch_' . Str::random(24);

        return PaymentResult::success($reference, [
            'gateway'  => $this->getName(),
            'charge'   => $reference,
            'amount'   => (int) bcmul($context->amount, '100', 0),
            'currency' => strtolower($context->currency),
        ]);
    }

    public function getName(): string
    {
        return 'stripe';
    }
}
