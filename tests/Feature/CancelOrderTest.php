<?php

namespace Tests\Feature;

use App\Actions\CancelOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CancelOrderTest extends TestCase
{
    use RefreshDatabase;

    private function orderWithStock(OrderStatus $status = OrderStatus::Pending): array
    {
        $order = Order::factory()->status($status)->create();
        $product = Product::factory()->withStock(10)->create();
        OrderItem::factory()->for($order)->for($product)->create(['quantity' => 3]);

        return [$order, $product];
    }

    public function test_customer_can_cancel_a_pending_order_and_stock_goes_back(): void
    {
        [$order, $product] = $this->orderWithStock();
        Payment::factory()->for($order)->create(['method' => PaymentMethod::CashOnDelivery, 'status' => PaymentStatus::Pending]);

        $this->actingAs($order->user)
            ->post(route('orders.cancel', $order), ['reason' => 'Ordered by mistake'])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('status', "Order {$order->order_number} has been cancelled.");

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(13, $product->inventory->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'user_id' => $order->user_id,
            'type' => StockMovementType::Cancellation->value,
            'quantity_change' => 3,
            'quantity_after' => 13,
        ]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status' => 'cancelled',
            'changed_by' => $order->user_id,
            'note' => 'Cancelled by customer · Ordered by mistake',
        ]);
        $this->assertSame(PaymentStatus::Cancelled, $order->payments()->sole()->status);
    }

    public function test_paid_online_payment_is_marked_refunded(): void
    {
        [$order] = $this->orderWithStock(OrderStatus::Confirmed);
        Payment::factory()->for($order)->paidVia(PaymentMethod::Bkash)->create();

        $this->actingAs($order->user)->post(route('orders.cancel', $order), ['reason' => 'Other']);

        $this->assertSame(PaymentStatus::Refunded, $order->payments()->sole()->status);
        $this->assertStringContainsString('payment refunded (simulated)', $order->statusHistories->last()->note);
    }

    public function test_orders_being_packed_or_later_cannot_be_cancelled_by_the_customer(): void
    {
        foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Cancelled] as $status) {
            [$order, $product] = $this->orderWithStock($status);

            $this->actingAs($order->user)
                ->post(route('orders.cancel', $order), ['reason' => 'Other'])
                ->assertForbidden();

            $this->assertSame($status, $order->fresh()->status);
            $this->assertSame(10, $product->inventory->fresh()->quantity);
        }
    }

    public function test_a_reason_from_the_list_is_required(): void
    {
        [$order] = $this->orderWithStock();

        $this->actingAs($order->user)
            ->post(route('orders.cancel', $order), ['reason' => 'Because'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_customers_cannot_cancel_other_customers_orders(): void
    {
        [$order] = $this->orderWithStock();

        $this->actingAs(User::factory()->create())
            ->post(route('orders.cancel', $order), ['reason' => 'Other'])
            ->assertForbidden();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_cancelling_twice_never_restocks_twice(): void
    {
        [$order, $product] = $this->orderWithStock();
        $cancel = app(CancelOrder::class);

        $cancel->handle($order, $order->user, 'Other');

        try {
            $cancel->handle($order, $order->user, 'Other');
            $this->fail('A cancelled order was cancelled again.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('order', $exception->errors());
        }

        $this->assertSame(13, $product->inventory->fresh()->quantity);
        $this->assertSame(1, $order->stockMovements()->count());
    }

    public function test_deleted_products_are_skipped_when_restocking(): void
    {
        $order = Order::factory()->create();
        OrderItem::factory()->for($order)->create(['product_id' => null, 'product_name' => 'Old Product']);

        app(CancelOrder::class)->handle($order, $order->user);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(0, $order->stockMovements()->count());
    }

    public function test_order_page_offers_cancel_only_when_allowed(): void
    {
        [$pending] = $this->orderWithStock();
        [$shipped] = $this->orderWithStock(OrderStatus::Shipped);
        $shipped->update(['user_id' => $pending->user_id]);

        $this->actingAs($pending->user);
        $this->get(route('orders.show', $pending))->assertSee('Need to cancel?')->assertSee('Ordered by mistake');
        $this->get(route('orders.show', $shipped))->assertDontSee('Need to cancel?');
    }

    public function test_cancelled_simulated_payment_shows_a_warning_message(): void
    {
        $order = Order::factory()->create();
        Payment::factory()->for($order)->create(['method' => PaymentMethod::Nagad, 'status' => PaymentStatus::Pending, 'transaction_id' => null, 'paid_at' => null]);

        $this->actingAs($order->user)
            ->post(route('payments.complete', $order), ['decision' => 'cancel'])
            ->assertSessionHas('status_tone', 'warning');

        $this->get(route('orders.show', $order))->assertSee('alert-warning', false);
    }
}
