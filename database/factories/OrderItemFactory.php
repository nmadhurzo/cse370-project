<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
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
            'product_id' => Product::factory(),
            'product_name' => fn (array $attributes) => Product::find($attributes['product_id'])?->name ?? 'Organic Produce',
            'unit' => fn (array $attributes) => Product::find($attributes['product_id'])?->unit ?? '1 kg',
            'unit_price' => fn (array $attributes) => Product::find($attributes['product_id'])?->price ?? 100,
            'quantity' => fake()->numberBetween(1, 4),
        ];
    }
}
