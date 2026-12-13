<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\District;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    private function validAddress(array $overrides = []): array
    {
        return [
            'label' => 'Home',
            'recipient_name' => 'Karim Ahmed',
            'phone' => '01912-345678',
            'address_line' => 'House 4, Road 2',
            'area' => 'Mirpur',
            'district_id' => District::factory()->create()->id,
            ...$overrides,
        ];
    }

    public function test_first_address_becomes_the_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('checkout.create'))
            ->post(route('addresses.store'), $this->validAddress())
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHas('selected_address_id');

        $address = $user->addresses()->sole();
        $this->assertTrue($address->is_default);
        $this->assertSame('01912345678', $address->phone);
    }

    public function test_new_default_replaces_the_old_default(): void
    {
        $user = User::factory()->create();
        $old = Address::factory()->default()->for($user)->create();

        $this->actingAs($user)->post(route('addresses.store'), $this->validAddress(['is_default' => '1']));

        $this->assertFalse($old->fresh()->is_default);
        $this->assertSame(1, $user->addresses()->where('is_default', true)->count());
    }

    public function test_extra_address_is_not_default_unless_asked(): void
    {
        $user = User::factory()->create();
        Address::factory()->default()->for($user)->create();

        $this->actingAs($user)->post(route('addresses.store'), $this->validAddress());

        $this->assertSame(1, $user->addresses()->where('is_default', true)->count());
    }

    public function test_address_needs_valid_details(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('addresses.store'), $this->validAddress(['phone' => '0123', 'district_id' => 99999, 'area' => '']))
            ->assertSessionHasErrorsIn('address', ['phone', 'district_id', 'area']);

        $this->assertDatabaseCount('addresses', 0);
    }

    public function test_guests_cannot_save_addresses(): void
    {
        $this->post(route('addresses.store'), $this->validAddress())->assertRedirect(route('login'));
    }
}
