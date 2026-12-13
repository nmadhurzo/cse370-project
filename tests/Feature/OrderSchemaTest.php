<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_item_keeps_its_snapshot_after_the_product_is_deleted(): void
    {
        $product = Product::factory()->create(['name' => 'Himsagar Mango', 'price' => 180]);
        $item = OrderItem::factory()->for($product)->create(['quantity' => 3]);

        $product->delete();
        $item->refresh();

        $this->assertNull($item->product_id);
        $this->assertSame('Himsagar Mango', $item->product_name);
        $this->assertSame(540.0, $item->lineTotal());
    }

    public function test_order_item_price_does_not_follow_later_price_changes(): void
    {
        $product = Product::factory()->create(['price' => 450]);
        $item = OrderItem::factory()->for($product)->create();

        $product->update(['price' => 500]);

        $this->assertSame('450.00', $item->refresh()->unit_price);
    }

    public function test_customer_with_orders_cannot_be_deleted(): void
    {
        $order = Order::factory()->create();

        $this->expectException(QueryException::class);

        $order->user->delete();
    }

    public function test_latest_payment_is_the_most_recent_attempt(): void
    {
        $order = Order::factory()->create();
        Payment::factory()->for($order)->create(['method' => PaymentMethod::Bkash, 'status' => PaymentStatus::Failed]);
        $retry = Payment::factory()->for($order)->paidVia(PaymentMethod::Nagad)->create();

        $this->assertTrue($order->latestPayment->is($retry));
        $this->assertSame(PaymentMethod::Nagad, $order->latestPayment->method);
    }

    public function test_cancelled_orders_do_not_count_as_sales(): void
    {
        $delivered = Order::factory()->status(OrderStatus::Delivered)->create();
        Order::factory()->status(OrderStatus::Cancelled)->create();

        $this->assertEquals([$delivered->id], Order::countingAsSales()->pluck('id')->all());
    }

    public function test_only_orders_not_yet_shipped_can_be_cancelled(): void
    {
        $cancellable = array_filter(OrderStatus::cases(), fn (OrderStatus $status): bool => $status->isCancellable());

        $this->assertSame(
            [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Processing],
            array_values($cancellable),
        );
    }

    public function test_order_number_is_unique(): void
    {
        Order::factory()->create(['order_number' => 'ORD-00000001']);

        $this->expectException(QueryException::class);

        Order::factory()->create(['order_number' => 'ORD-00000001']);
    }

    public function test_status_history_lists_changes_oldest_first_with_who_made_them(): void
    {
        $order = Order::factory()->create();
        $admin = User::factory()->admin()->create();
        OrderStatusHistory::factory()->for($order)->create(['status' => OrderStatus::Shipped, 'changed_by' => $admin->id, 'created_at' => now()->subDay()]);
        OrderStatusHistory::factory()->for($order)->create(['status' => OrderStatus::Pending, 'created_at' => now()->subDays(3)]);
        OrderStatusHistory::factory()->for($order)->create(['status' => OrderStatus::Delivered, 'created_at' => now()]);

        $history = $order->statusHistories;

        $this->assertSame(
            [OrderStatus::Pending, OrderStatus::Shipped, OrderStatus::Delivered],
            $history->pluck('status')->all(),
        );
        $this->assertNull($history[0]->changedBy);
        $this->assertTrue($history[1]->changedBy->is($admin));
    }

    public function test_status_history_survives_deleting_the_admin_who_made_the_change(): void
    {
        $admin = User::factory()->admin()->create();
        $entry = OrderStatusHistory::factory()->create(['changed_by' => $admin->id]);

        $admin->delete();

        $this->assertNull($entry->fresh()->changed_by);
    }
}
