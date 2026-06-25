<?php

namespace App\Payment\Gateways;

use App\Exceptions\GatewayException;
use App\Payment\Contracts\PaymentGatewayInterface;
use App\Payment\PaymentContext;
use App\Payment\PaymentResult;
use Illuminate\Support\Str;

class PayPalGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $mode,
    ) {}

    public function process(PaymentContext $context): PaymentResult
    {
        if (empty($this->clientId) || empty($this->clientSecret)) {
            throw new GatewayException('PayPal gateway credentials are not configured.');
        }

        // Simulated gateway call — replace with PayPal SDK integration
        $simulatedSuccess = rand(1, 10) <= 9;

        if (! $simulatedSuccess) {
            return PaymentResult::failure('PayPal transaction could not be completed.', [
                'gateway' => $this->getName(),
                'code'    => 'PAYPAL_ERROR',
            ]);
        }

        $reference = 'PP-' . strtoupper(Str::random(14));

        return PaymentResult::success($reference, [
            'gateway'      => $this->getName(),
            'amount'       => $context->amount,
            'currency'     => $context->currency,
            'paypal_order' => $reference,
            'mode'         => $this->mode,
        ]);
    }

    public function getName(): string
    {
        return 'paypal';
    }
}
