<?php

namespace Tests\Feature;

use App\Actions\CancelOrder;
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

class OrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('orders.index'))->assertRedirect(route('login'));
    }

    public function test_customers_see_only_their_own_orders_newest_first(): void
    {
        $user = User::factory()->create();
        $older = Order::factory()->for($user)->create(['order_number' => 'ORD-OLDER', 'placed_at' => now()->subDays(3)]);
        $newer = Order::factory()->for($user)->create(['order_number' => 'ORD-NEWER', 'placed_at' => now()]);
        Order::factory()->create(['order_number' => 'ORD-SOMEONE-ELSE']);

        $this->actingAs($user)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSeeInOrder(['ORD-NEWER', 'ORD-OLDER'])
            ->assertDontSee('ORD-SOMEONE-ELSE');
    }

    public function test_order_card_shows_items_and_total(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->for($user)->create(['total' => 1070]);
        OrderItem::factory()->for($order)->create(['product_name' => 'Chinigura Rice', 'quantity' => 2]);
        OrderItem::factory()->for($order)->create(['product_name' => 'Khalisha Honey', 'quantity' => 1]);

        $this->actingAs($user)
            ->get(route('orders.index'))
            ->assertSee('Chinigura Rice, Khalisha Honey')
            ->assertSee('3 items')
            ->assertSee('৳1,070');
    }

    public function test_tabs_filter_by_status_and_show_counts(): void
    {
        $user = User::factory()->create();
        Order::factory()->for($user)->status(OrderStatus::Pending)->create(['order_number' => 'ORD-PENDING']);
        Order::factory()->for($user)->status(OrderStatus::Shipped)->create(['order_number' => 'ORD-SHIPPED']);
        Order::factory()->for($user)->status(OrderStatus::Delivered)->create(['order_number' => 'ORD-DELIVERED']);
        Order::factory()->for($user)->status(OrderStatus::Cancelled)->create(['order_number' => 'ORD-CANCELLED']);

        $this->actingAs($user);

        $active = $this->get(route('orders.index', ['tab' => 'active']))->assertOk();
        $active->assertSee(['ORD-PENDING', 'ORD-SHIPPED'])->assertDontSee(['ORD-DELIVERED', 'ORD-CANCELLED']);
        $this->assertSame(['all' => 4, 'active' => 2, 'delivered' => 1, 'cancelled' => 1], $active->viewData('tabCounts')->all());

        $this->get(route('orders.index', ['tab' => 'cancelled']))
            ->assertSee('ORD-CANCELLED')
            ->assertDontSee('ORD-PENDING');
    }

    public function test_unknown_tab_shows_all_orders(): void
    {
        $user = User::factory()->create();
        Order::factory()->for($user)->status(OrderStatus::Delivered)->create(['order_number' => 'ORD-DELIVERED']);

        $this->actingAs($user)
            ->get(route('orders.index', ['tab' => 'nonsense']))
            ->assertOk()
            ->assertSee('ORD-DELIVERED');
    }

    public function test_empty_history_invites_the_customer_to_shop(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('orders.index'))
            ->assertSee('No orders yet')
            ->assertSee('Start shopping');
    }

    public function test_list_is_paginated(): void
    {
        $user = User::factory()->create();
        Order::factory()->for($user)->count(12)->create();

        $this->actingAs($user)
            ->get(route('orders.index'))
            ->assertViewHas('orders', fn ($orders) => $orders->count() === 10 && $orders->total() === 12);
    }

    public function test_order_list_shows_product_photos_and_a_cancelled_payment_reads_cancelled(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['image_path' => 'products/mango.jpg']);
        $order = Order::factory()->for($user)->create();
        OrderItem::factory()->for($order)->for($product)->create();
        Payment::factory()->for($order)->create(['method' => PaymentMethod::CashOnDelivery, 'status' => PaymentStatus::Pending, 'transaction_id' => null, 'paid_at' => null]);

        app(CancelOrder::class)->handle($order, $user, 'Ordered by mistake');

        $this->actingAs($user)->get(route('orders.index'))
            ->assertSee('/storage/products/mango.jpg', false)
            ->assertSee('Cash on Delivery (cancelled)')
            ->assertDontSee('(failed)');
    }
}
