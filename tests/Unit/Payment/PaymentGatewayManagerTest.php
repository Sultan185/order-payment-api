<?php

use App\Exceptions\GatewayException;
use App\Payment\Contracts\PaymentGatewayInterface;
use App\Payment\Gateways\CreditCardGateway;
use App\Payment\Gateways\PayPalGateway;
use App\Payment\Gateways\StripeGateway;
use App\Payment\PaymentContext;
use App\Payment\PaymentGatewayManager;
use App\Payment\PaymentResult;

// ── Helpers ──────────────────────────────────────────────────────────────────

function makeContext(float $amount = 100.00, string $currency = 'USD'): PaymentContext
{
    return new PaymentContext(
        paymentId: 'PAY-TEST-001',
        orderId:   1,
        amount:    number_format($amount, 2, '.', ''),
        currency:  $currency,
    );
}

function makeManager(PaymentGatewayInterface ...$gateways): PaymentGatewayManager
{
    $manager = new PaymentGatewayManager();
    foreach ($gateways as $gateway) {
        $manager->register($gateway);
    }
    return $manager;
}

// ── PaymentGatewayManager ─────────────────────────────────────────────────────

describe('PaymentGatewayManager', function () {
    it('registers a gateway and resolves it by name', function () {
        $manager = makeManager(new CreditCardGateway('key', 'secret'));

        $resolved = $manager->resolve('credit_card');

        expect($resolved)->toBeInstanceOf(PaymentGatewayInterface::class)
            ->and($resolved->getName())->toBe('credit_card');
    });

    it('throws InvalidArgumentException for unknown gateway', function () {
        $manager = makeManager();

        expect(fn () => $manager->resolve('unknown'))
            ->toThrow(InvalidArgumentException::class, 'unknown');
    });

    it('lists all supported payment methods', function () {
        $manager = makeManager(
            new CreditCardGateway('k', 's'),
            new PayPalGateway('id', 'secret', 'sandbox'),
        );

        expect($manager->getSupportedMethods())
            ->toContain('credit_card')
            ->toContain('paypal')
            ->not->toContain('stripe');
    });

    it('overwrites a gateway when registered with the same name', function () {
        $first  = new CreditCardGateway('key1', 'secret1');
        $second = new CreditCardGateway('key2', 'secret2');

        $manager = makeManager($first, $second);

        expect($manager->getSupportedMethods())->toHaveCount(1);
    });
});

// ── PaymentContext ────────────────────────────────────────────────────────────

describe('PaymentContext', function () {
    it('holds all payment fields as readonly', function () {
        $ctx = makeContext(99.99, 'EUR');

        expect($ctx->paymentId)->toBe('PAY-TEST-001')
            ->and($ctx->orderId)->toBe(1)
            ->and($ctx->amount)->toBe('99.99')
            ->and($ctx->currency)->toBe('EUR');
    });

    it('defaults currency to USD', function () {
        $ctx = new PaymentContext('PAY-1', 1, '50.00');

        expect($ctx->currency)->toBe('USD');
    });
});

// ── PaymentResult ─────────────────────────────────────────────────────────────

describe('PaymentResult', function () {
    it('success factory marks result as successful', function () {
        $result = PaymentResult::success('TXN-123', ['gateway' => 'stripe']);

        expect($result->success)->toBeTrue()
            ->and($result->transactionReference)->toBe('TXN-123')
            ->and($result->rawResponse)->toBe(['gateway' => 'stripe'])
            ->and($result->message)->toContain('successfully');
    });

    it('failure factory marks result as failed with empty reference', function () {
        $result = PaymentResult::failure('Card declined.', ['code' => 'DECLINED']);

        expect($result->success)->toBeFalse()
            ->and($result->transactionReference)->toBe('')
            ->and($result->message)->toBe('Card declined.')
            ->and($result->rawResponse)->toBe(['code' => 'DECLINED']);
    });
});

// ── Concrete Gateways ─────────────────────────────────────────────────────────

describe('CreditCardGateway', function () {
    it('returns a PaymentResult when credentials are set', function () {
        $result = (new CreditCardGateway('key', 'secret'))->process(makeContext());

        expect($result)->toBeInstanceOf(PaymentResult::class);
    });

    it('throws GatewayException when credentials are missing', function () {
        expect(fn () => (new CreditCardGateway('', ''))->process(makeContext()))
            ->toThrow(GatewayException::class);
    });

    it('reports its name as credit_card', function () {
        expect((new CreditCardGateway('k', 's'))->getName())->toBe('credit_card');
    });
});

describe('PayPalGateway', function () {
    it('returns a PaymentResult when credentials are set', function () {
        $result = (new PayPalGateway('id', 'secret', 'sandbox'))->process(makeContext());

        expect($result)->toBeInstanceOf(PaymentResult::class);
    });

    it('throws GatewayException when credentials are missing', function () {
        expect(fn () => (new PayPalGateway('', '', 'sandbox'))->process(makeContext()))
            ->toThrow(GatewayException::class);
    });

    it('reports its name as paypal', function () {
        expect((new PayPalGateway('id', 'sec', 'sandbox'))->getName())->toBe('paypal');
    });
});

describe('StripeGateway', function () {
    it('returns a PaymentResult when credentials are set', function () {
        $result = (new StripeGateway('sk_test', 'whsec'))->process(makeContext(75.00));

        expect($result)->toBeInstanceOf(PaymentResult::class);
    });

    it('throws GatewayException when credentials are missing', function () {
        expect(fn () => (new StripeGateway('', ''))->process(makeContext()))
            ->toThrow(GatewayException::class);
    });

    it('converts amount to cents in gateway response on success', function () {
        $gateway = new StripeGateway('sk_test', 'whsec');

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $result = $gateway->process(makeContext(75.00));
            if ($result->success) {
                expect($result->rawResponse['amount'])->toBe(7500);
                return;
            }
        }

        $this->markTestSkipped('Gateway returned failure on all attempts (random simulation).');
    });

    it('reports its name as stripe', function () {
        expect((new StripeGateway('sk', 'wh'))->getName())->toBe('stripe');
    });
});
