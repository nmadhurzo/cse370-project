<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\CartItem;
use App\Models\District;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed();
    }

    public function test_every_products_stock_matches_its_movement_log(): void
    {
        $products = Product::with(['inventory', 'stockMovements' => fn ($query) => $query->orderBy('id')])->get();

        $this->assertNotEmpty($products);

        foreach ($products as $product) {
            $this->assertNotNull($product->inventory, "{$product->name} has no inventory");
            $this->assertSame(StockMovementType::Restock, $product->stockMovements->first()->type, "{$product->name} does not start with a restock");
            $this->assertSame($product->inventory->quantity, (int) $product->stockMovements->sum('quantity_change'), "{$product->name} stock does not match its movements");
            $this->assertSame($product->inventory->quantity, $product->stockMovements->last()->quantity_after);
            $this->assertGreaterThanOrEqual(0, $product->inventory->quantity);
        }
    }

    public function test_sample_orders_are_consistent(): void
    {
        $orders = Order::with(['items', 'latestPayment', 'statusHistories'])->get();

        $this->assertGreaterThan(50, $orders->count());
        $this->assertSame(0, CartItem::count(), 'Seeding should leave no carts behind');

        foreach ($orders as $order) {
            $this->assertNotEmpty($order->items);
            $this->assertEquals((float) $order->subtotal, $order->items->sum(fn ($item) => $item->lineTotal()));
            $this->assertSame($order->status, $order->statusHistories->last()->status);
            $this->assertFalse($order->placed_at->isFuture());

            if ($order->status === OrderStatus::Delivered) {
                $this->assertSame(PaymentStatus::Paid, $order->latestPayment->status, "{$order->order_number} delivered but unpaid");
            }
        }
    }

    public function test_seeds_one_admin_and_customers_with_default_addresses(): void
    {
        $this->assertSame(1, User::where('role', UserRole::Admin)->count());

        $customers = User::customers()->withCount(['addresses' => fn ($query) => $query->where('is_default', true)])->get();

        $this->assertNotEmpty($customers);
        $this->assertTrue($customers->every(fn (User $customer): bool => $customer->addresses_count === 1));
    }

    public function test_seeds_all_64_districts_each_in_a_delivery_zone(): void
    {
        $districts = District::with('deliveryZone')->get();

        $this->assertCount(64, $districts);
        $this->assertCount(8, $districts->unique('division'));
        $this->assertSame('Inside Dhaka', $districts->firstWhere('name', 'Dhaka')->deliveryZone->name);
        $this->assertSame('Dhaka Suburbs', $districts->firstWhere('name', 'Gazipur')->deliveryZone->name);
        $this->assertSame('Outside Dhaka', $districts->firstWhere('name', 'Sylhet')->deliveryZone->name);
    }

    public function test_products_get_their_credited_photos(): void
    {
        $withPhoto = Product::query()->whereNotNull('image_path')->get();

        $this->assertCount(count(config('photo_credits')), $withPhoto);
        foreach ($withPhoto as $product) {
            $this->assertArrayHasKey($product->sku, config('photo_credits'));
            Storage::disk('public')->assertExists($product->image_path);
        }
    }
}
