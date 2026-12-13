<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Organic '.Str::title(fake()->unique()->words(2, true));

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'sku' => strtoupper(fake()->unique()->bothify('ORG-####-??')),
            'description' => fake()->paragraph(),
            'price' => fake()->randomFloat(2, 30, 1500),
            'unit' => fake()->randomElement(['500 g', '1 kg', '1 L', '12 pcs', '1 bundle']),
            'origin' => fake()->randomElement(['Rajshahi', 'Dinajpur', 'Bogura', 'Jashore', 'Sylhet', null]),
            'image_path' => null,
            'is_active' => true,
            'is_featured' => false,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }

    /**
     * Give the product an inventory record holding the given quantity.
     */
    public function withStock(int $quantity = 50): static
    {
        return $this->has(Inventory::factory()->state(['quantity' => $quantity]));
    }
}
