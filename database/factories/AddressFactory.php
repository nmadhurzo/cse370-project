<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\District;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => fake()->randomElement(['Home', 'Office', null]),
            'recipient_name' => fake()->name(),
            'phone' => fake()->numerify('017########'),
            'address_line' => 'House '.fake()->numberBetween(1, 120).', Road '.fake()->numberBetween(1, 30),
            'area' => fake()->randomElement(['Dhanmondi', 'Mirpur', 'Uttara', 'Sadar', 'Station Road', 'College Road']),
            'district_id' => District::factory(),
            'is_default' => false,
        ];
    }

    public function default(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_default' => true,
        ]);
    }
}
