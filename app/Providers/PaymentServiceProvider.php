<?php

namespace App\Providers;

use App\Payment\Gateways\CreditCardGateway;
use App\Payment\Gateways\PayPalGateway;
use App\Payment\Gateways\StripeGateway;
use App\Payment\PaymentGatewayManager;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGatewayManager::class, function () {
            $manager = new PaymentGatewayManager();

            $manager->register(new CreditCardGateway(
                apiKey: config('payment.gateways.credit_card.api_key', ''),
                apiSecret: config('payment.gateways.credit_card.api_secret', ''),
            ));

            $manager->register(new PayPalGateway(
                clientId: config('payment.gateways.paypal.client_id', ''),
                clientSecret: config('payment.gateways.paypal.client_secret', ''),
                mode: config('payment.gateways.paypal.mode', 'sandbox'),
            ));

            $manager->register(new StripeGateway(
                secretKey: config('payment.gateways.stripe.secret_key', ''),
                webhookSecret: config('payment.gateways.stripe.webhook_secret', ''),
            ));

            return $manager;
        });
    }
}
