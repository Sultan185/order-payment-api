<?php

namespace App\Payment;

final class PaymentResult
{
    public function __construct(
        public readonly bool   $success,
        public readonly string $transactionReference,
        public readonly string $message,
        public readonly array  $rawResponse = [],
    ) {}

    public static function success(string $reference, array $raw = []): self
    {
        return new self(
            success: true,
            transactionReference: $reference,
            message: 'Payment processed successfully.',
            rawResponse: $raw,
        );
    }

    public static function failure(string $message, array $raw = []): self
    {
        return new self(
            success: false,
            transactionReference: '',
            message: $message,
            rawResponse: $raw,
        );
    }
}
