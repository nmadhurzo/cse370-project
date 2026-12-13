<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\DeliveryZone;
use App\Models\District;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryZoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_address_delivery_charge_comes_from_its_districts_zone(): void
    {
        $zone = DeliveryZone::factory()->create(['charge' => 100]);
        $address = Address::factory()->for(District::factory()->for($zone))->create();

        $this->assertSame('100.00', $address->district->deliveryZone->charge);
    }

    public function test_changing_a_zone_charge_applies_to_all_its_districts(): void
    {
        $zone = DeliveryZone::factory()->create(['charge' => 60]);
        $address = Address::factory()->for(District::factory()->for($zone))->create();

        $zone->update(['charge' => 80]);

        $this->assertSame('80.00', $address->fresh()->district->deliveryZone->charge);
    }

    public function test_zone_with_districts_cannot_be_deleted(): void
    {
        $district = District::factory()->create();

        $this->expectException(QueryException::class);

        $district->deliveryZone->delete();
    }

    public function test_district_used_by_an_address_cannot_be_deleted(): void
    {
        $address = Address::factory()->create();

        $this->expectException(QueryException::class);

        $address->district->delete();
    }
}
