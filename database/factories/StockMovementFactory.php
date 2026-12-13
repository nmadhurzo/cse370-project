<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(10, 100);

        return [
            'product_id' => Product::factory(),
            'order_id' => null,
            'user_id' => null,
            'type' => StockMovementType::Restock,
            'quantity_change' => $quantity,
            'quantity_after' => $quantity,
            'note' => null,
        ];
    }
}
