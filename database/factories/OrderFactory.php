<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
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
        $subtotal = fake()->randomFloat(2, 200, 5000);
        $deliveryCharge = fake()->randomElement([60, 120]);

        return [
            'user_id' => User::factory(),
            'order_number' => 'ORD-'.fake()->unique()->numerify('########'),
            'status' => OrderStatus::Pending,
            'subtotal' => $subtotal,
            'delivery_charge' => $deliveryCharge,
            'total' => $subtotal + $deliveryCharge,
            'shipping_name' => fake()->name(),
            'shipping_phone' => fake()->numerify('018########'),
            'shipping_address' => 'House '.fake()->numberBetween(1, 120).', Road '.fake()->numberBetween(1, 30),
            'shipping_area' => 'Dhanmondi',
            'shipping_district' => 'Dhaka',
            'notes' => null,
            'placed_at' => now(),
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }
}
