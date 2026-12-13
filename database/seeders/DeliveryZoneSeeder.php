<?php

namespace Database\Seeders;

use App\Models\DeliveryZone;
use Illuminate\Database\Seeder;

class DeliveryZoneSeeder extends Seeder
{
    /**
     * Delivery zones: [name, charge in BDT, estimated delivery].
     *
     * @var list<array{0: string, 1: int, 2: string}>
     */
    private const array ZONES = [
        ['Inside Dhaka', 60, '1-2 days'],
        ['Dhaka Suburbs', 100, '2-3 days'],
        ['Outside Dhaka', 130, '3-5 days'],
    ];

    /**
     * Districts that are not "Outside Dhaka", by zone name.
     *
     * @var array<string, list<string>>
     */
    private const array ZONE_DISTRICTS = [
        'Inside Dhaka' => ['Dhaka'],
        'Dhaka Suburbs' => ['Gazipur', 'Narayanganj', 'Munshiganj', 'Manikganj', 'Narsingdi'],
    ];

    /**
     * All 64 districts of Bangladesh, by division.
     *
     * @var array<string, list<string>>
     */
    private const array DISTRICTS_BY_DIVISION = [
        'Dhaka' => ['Dhaka', 'Faridpur', 'Gazipur', 'Gopalganj', 'Kishoreganj', 'Madaripur', 'Manikganj', 'Munshiganj', 'Narayanganj', 'Narsingdi', 'Rajbari', 'Shariatpur', 'Tangail'],
        'Chattogram' => ['Bandarban', 'Brahmanbaria', 'Chandpur', 'Chattogram', "Cox's Bazar", 'Cumilla', 'Feni', 'Khagrachhari', 'Lakshmipur', 'Noakhali', 'Rangamati'],
        'Rajshahi' => ['Bogura', 'Chapainawabganj', 'Joypurhat', 'Naogaon', 'Natore', 'Pabna', 'Rajshahi', 'Sirajganj'],
        'Khulna' => ['Bagerhat', 'Chuadanga', 'Jashore', 'Jhenaidah', 'Khulna', 'Kushtia', 'Magura', 'Meherpur', 'Narail', 'Satkhira'],
        'Barishal' => ['Barguna', 'Barishal', 'Bhola', 'Jhalokati', 'Patuakhali', 'Pirojpur'],
        'Sylhet' => ['Habiganj', 'Moulvibazar', 'Sunamganj', 'Sylhet'],
        'Rangpur' => ['Dinajpur', 'Gaibandha', 'Kurigram', 'Lalmonirhat', 'Nilphamari', 'Panchagarh', 'Rangpur', 'Thakurgaon'],
        'Mymensingh' => ['Jamalpur', 'Mymensingh', 'Netrokona', 'Sherpur'],
    ];

    /**
     * Seed the delivery zones and assign every district to one.
     */
    public function run(): void
    {
        $zones = collect(self::ZONES)->mapWithKeys(fn (array $zone): array => [
            $zone[0] => DeliveryZone::query()->updateOrCreate(
                ['name' => $zone[0]],
                ['charge' => $zone[1], 'estimated_delivery' => $zone[2], 'is_active' => true],
            ),
        ]);

        foreach (self::DISTRICTS_BY_DIVISION as $division => $districts) {
            foreach ($districts as $districtName) {
                $zoneName = collect(self::ZONE_DISTRICTS)
                    ->search(fn (array $zoneDistricts): bool => in_array($districtName, $zoneDistricts, true)) ?: 'Outside Dhaka';

                $zones[$zoneName]->districts()->updateOrCreate(
                    ['name' => $districtName],
                    ['division' => $division],
                );
            }
        }
    }
}
