<?php

namespace App\Payment;

final readonly class PaymentContext
{
    public function __construct(
        public string $paymentId,
        public int    $orderId,
        public string $amount,
        public string $currency = 'USD',
    ) {}
}
