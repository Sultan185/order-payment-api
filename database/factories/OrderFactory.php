<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'        => \App\Models\User::factory(),
            'customer_name'  => $this->faker->name(),
            'customer_email' => $this->faker->safeEmail(),
            'customer_phone' => $this->faker->phoneNumber(),
            'total_amount'   => $this->faker->randomFloat(2, 10, 500),
            'status'         => $this->faker->randomElement(\App\Enums\OrderStatus::cases()),
            'notes'          => $this->faker->optional()->sentence(),
        ];
    }
}
