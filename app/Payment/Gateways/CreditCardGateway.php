<?php

namespace App\Payment\Gateways;

use App\Payment\Contracts\PaymentGatewayInterface;
use App\Payment\PaymentContext;
use App\Payment\PaymentResult;
use Illuminate\Support\Str;

class CreditCardGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $apiSecret,
    ) {}

    public function process(PaymentContext $context): PaymentResult
    {
        if (empty($this->apiKey) || empty($this->apiSecret)) {
            throw new \App\Exceptions\GatewayException('Credit card gateway credentials are not configured.');
        }

        // Simulated gateway call — replace with real SDK integration
        $simulatedSuccess = rand(1, 10) <= 8;

        if (! $simulatedSuccess) {
            return PaymentResult::failure('Credit card declined by issuing bank.', [
                'gateway' => $this->getName(),
                'code'    => 'CARD_DECLINED',
            ]);
        }

        $reference = 'CC-' . strtoupper(Str::random(12));

        return PaymentResult::success($reference, [
            'gateway'   => $this->getName(),
            'amount'    => $context->amount,
            'currency'  => $context->currency,
            'reference' => $reference,
        ]);
    }

    public function getName(): string
    {
        return 'credit_card';
    }
}
