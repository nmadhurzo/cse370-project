<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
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
            'order_id' => Order::factory(),
            'method' => PaymentMethod::CashOnDelivery,
            'status' => PaymentStatus::Pending,
            'amount' => fn (array $attributes) => Order::find($attributes['order_id'])?->total ?? 500,
            'transaction_id' => null,
            'payer_phone' => null,
            'paid_at' => null,
        ];
    }

    /**
     * A completed (simulated) mobile banking payment.
     */
    public function paidVia(PaymentMethod $method): static
    {
        return $this->state(fn (array $attributes) => [
            'method' => $method,
            'status' => PaymentStatus::Paid,
            'transaction_id' => strtoupper(fake()->unique()->bothify('??##??##??')),
            'payer_phone' => fake()->numerify('017########'),
            'paid_at' => now(),
        ]);
    }
}
