<?php

namespace App\Payment;

use App\Payment\Contracts\PaymentGatewayInterface;
use InvalidArgumentException;

class PaymentGatewayManager
{
    /** @var array<string, PaymentGatewayInterface> */
    private array $gateways = [];

    public function register(PaymentGatewayInterface $gateway): void
    {
        $this->gateways[$gateway->getName()] = $gateway;
    }

    public function resolve(string $method): PaymentGatewayInterface
    {
        if (! array_key_exists($method, $this->gateways)) {
            throw new InvalidArgumentException(
                "Payment gateway [{$method}] is not supported. Available: " . implode(', ', array_keys($this->gateways))
            );
        }

        return $this->gateways[$method];
    }

    public function getSupportedMethods(): array
    {
        return array_keys($this->gateways);
    }
}
