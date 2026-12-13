<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\District;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed a local admin account and sample customers.
     *
     * Both demo accounts use the factory's default password ("password"); for local development only.
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Store Admin',
            'email' => 'admin@example.com',
        ]);

        $demoCustomer = User::factory()->create([
            'name' => 'Demo Customer',
            'email' => 'customer@example.com',
        ]);
        Address::factory()->for($demoCustomer)->default()->create([
            'label' => 'Home',
            'recipient_name' => $demoCustomer->name,
            'phone' => $demoCustomer->phone,
            'district_id' => District::query()->where('name', 'Dhaka')->value('id'),
            'area' => 'Dhanmondi',
        ]);

        User::factory(10)
            ->has(Address::factory()->default()->recycle(District::all())->state(fn (array $attributes, User $user): array => [
                'recipient_name' => $user->name,
                'phone' => $user->phone ?? $attributes['phone'],
            ]))
            ->create();
    }
}
