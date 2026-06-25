<?php

namespace Database\Factories;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_id'            => 'PAY-' . strtoupper(\Illuminate\Support\Str::uuid()),
            'order_id'              => \App\Models\Order::factory(),
            'amount'                => $this->faker->randomFloat(2, 10, 500),
            'status'                => $this->faker->randomElement(\App\Enums\PaymentStatus::cases()),
            'payment_method'        => $this->faker->randomElement(['credit_card', 'paypal', 'stripe']),
            'transaction_reference' => 'TXN-' . strtoupper(\Illuminate\Support\Str::random(12)),
            'gateway_response'      => ['simulated' => true],
        ];
    }
}
