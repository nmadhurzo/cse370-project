<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    private function codOrder(OrderStatus $status = OrderStatus::Pending): Order
    {
        $order = Order::factory()->status($status)->create(['total' => 500]);
        Payment::factory()->for($order)->create(['method' => PaymentMethod::CashOnDelivery, 'status' => PaymentStatus::Pending, 'amount' => 500, 'transaction_id' => null, 'paid_at' => null]);

        return $order;
    }

    public function test_order_list_searches_and_filters(): void
    {
        $this->codOrder()->update(['order_number' => 'ORD-FIND-ME', 'shipping_name' => 'Rahim Uddin']);
        $this->codOrder(OrderStatus::Delivered)->update(['order_number' => 'ORD-DELIVERED']);
        $bkash = Order::factory()->create(['order_number' => 'ORD-BKASH']);
        Payment::factory()->for($bkash)->paidVia(PaymentMethod::Bkash)->create();

        $this->actingAs($this->admin);

        $this->get(route('admin.orders.index', ['q' => 'rahim']))->assertSee('ORD-FIND-ME')->assertDontSee('ORD-DELIVERED');
        $this->get(route('admin.orders.index', ['status' => 'delivered']))->assertSee('ORD-DELIVERED')->assertDontSee('ORD-FIND-ME');
        $this->get(route('admin.orders.index', ['method' => 'bkash']))->assertSee('ORD-BKASH')->assertDontSee('ORD-FIND-ME');
    }

    public function test_status_tab_counts_follow_the_search(): void
    {
        $this->codOrder()->update(['shipping_name' => 'Rahim Uddin']);
        $this->codOrder(OrderStatus::Delivered)->update(['shipping_name' => 'Rahim Uddin']);
        $this->codOrder(OrderStatus::Delivered)->update(['shipping_name' => 'Karim Ahmed']);

        $counts = $this->actingAs($this->admin)
            ->get(route('admin.orders.index', ['q' => 'rahim']))
            ->viewData('statusCounts');

        $this->assertSame(2, (int) $counts->sum());
        $this->assertSame(1, (int) $counts['delivered']);
    }

    public function test_order_page_offers_the_next_steps(): void
    {
        $order = $this->codOrder();

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Confirm order')
            ->assertSee('Cancel order')
            ->assertDontSee('Mark shipped');
    }

    public function test_admin_moves_an_order_through_to_delivered_and_cash_is_collected(): void
    {
        $order = $this->codOrder();
        $this->actingAs($this->admin);

        foreach (['confirmed', 'processing', 'shipped', 'delivered'] as $status) {
            $this->post(route('admin.orders.status.store', $order), ['status' => $status, 'note' => $status === 'shipped' ? 'Courier ref 123' : null])
                ->assertRedirect(route('admin.orders.show', $order))
                ->assertSessionHasNoErrors();
        }

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->latestPayment->status);
        $this->assertNotNull($order->latestPayment->paid_at);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'shipped', 'note' => 'Courier ref 123', 'changed_by' => $this->admin->id]);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'delivered', 'note' => 'Cash collected on delivery']);
    }

    public function test_steps_cannot_be_skipped_or_reversed(): void
    {
        $order = $this->codOrder();
        $delivered = $this->codOrder(OrderStatus::Delivered);
        $this->actingAs($this->admin);

        $this->post(route('admin.orders.status.store', $order), ['status' => 'shipped'])->assertSessionHasErrors('order');
        $this->post(route('admin.orders.status.store', $delivered), ['status' => 'pending'])->assertSessionHasErrors('order');
        $this->post(route('admin.orders.status.store', $delivered), ['status' => 'cancelled', 'note' => 'Too late'])->assertSessionHasErrors('order');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertSame(OrderStatus::Delivered, $delivered->fresh()->status);
    }

    public function test_unpaid_online_orders_cannot_be_confirmed(): void
    {
        $order = Order::factory()->create();
        Payment::factory()->for($order)->create(['method' => PaymentMethod::Nagad, 'status' => PaymentStatus::Pending, 'transaction_id' => null, 'paid_at' => null]);

        $this->actingAs($this->admin)
            ->post(route('admin.orders.status.store', $order), ['status' => 'confirmed'])
            ->assertSessionHasErrors(['order' => "Waiting for the customer's Nagad payment. Confirm it once it is paid."]);
    }

    public function test_admin_can_cancel_while_processing_with_a_reason_and_stock_returns(): void
    {
        $order = $this->codOrder(OrderStatus::Processing);
        $product = Product::factory()->withStock(5)->create();
        OrderItem::factory()->for($order)->for($product)->create(['quantity' => 2]);
        $this->actingAs($this->admin);

        $this->post(route('admin.orders.status.store', $order), ['status' => 'cancelled'])->assertSessionHasErrors('note');

        $this->post(route('admin.orders.status.store', $order), ['status' => 'cancelled', 'note' => 'Customer unreachable'])
            ->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(7, $product->inventory->fresh()->quantity);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'cancelled', 'note' => 'Cancelled by shop · Customer unreachable']);
    }
}
