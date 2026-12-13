<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Date::setTestNow('2026-12-12 15:00:00');
        $this->admin = User::factory()->admin()->create(['created_at' => now()->subYear()]);
    }

    private function order(float $total, string $placedAt, OrderStatus $status = OrderStatus::Delivered, PaymentMethod $method = PaymentMethod::CashOnDelivery): Order
    {
        $order = Order::factory()->status($status)->create(['total' => $total, 'placed_at' => $placedAt]);
        Payment::factory()->for($order)->paidVia($method)->create(['amount' => $total]);

        return $order;
    }

    public function test_totals_exclude_cancelled_orders_and_compare_with_the_previous_period(): void
    {
        $this->order(1000, '2026-12-10 10:00');
        $this->order(500, '2026-12-01 10:00');
        $this->order(9999, '2026-12-05 10:00', OrderStatus::Cancelled);
        $this->order(750, '2026-11-01 10:00');

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard', ['range' => 30]))->assertOk();

        $current = $response->viewData('current');
        $this->assertSame(1500.0, $current['sales']);
        $this->assertSame(2, $current['orders']);
        $this->assertSame(750.0, $current['average']);
        $this->assertSame(1, $current['cancelled']);
        $this->assertSame(750.0, $response->viewData('previous')['sales']);
        $response->assertSee('Up 100%');
    }

    public function test_daily_series_has_one_entry_per_day_including_empty_days(): void
    {
        $this->order(300, '2026-12-12 09:00');
        $this->order(200, '2026-12-12 18:00');

        $daily = $this->actingAs($this->admin)->get(route('admin.dashboard', ['range' => 7]))->viewData('dailySales');

        $this->assertCount(7, $daily);
        $this->assertSame('2026-12-06', $daily->first()['date']->toDateString());
        $this->assertSame(['sales' => 500.0, 'orders' => 2], ['sales' => $daily->last()['sales'], 'orders' => $daily->last()['orders']]);
        $this->assertSame(0.0, $daily->first()['sales']);
    }

    public function test_payment_split_and_top_products(): void
    {
        $cod = $this->order(400, '2026-12-11 10:00');
        $bkash = $this->order(600, '2026-12-11 11:00', method: PaymentMethod::Bkash);
        OrderItem::factory()->for($cod)->create(['product_id' => null, 'product_name' => 'Chinigura Rice', 'unit_price' => 180, 'quantity' => 2]);
        OrderItem::factory()->for($bkash)->create(['product_id' => null, 'product_name' => 'Khalisha Honey', 'unit_price' => 650, 'quantity' => 1]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $split = $response->viewData('paymentSplit')->mapWithKeys(fn ($row) => [$row['method']->value => $row['sales']]);
        $this->assertSame(['cod' => 400.0, 'bkash' => 600.0, 'nagad' => 0.0], $split->all());
        $this->assertSame(['Khalisha Honey', 'Chinigura Rice'], $response->viewData('topProducts')->pluck('product_name')->all());
    }

    public function test_unknown_range_falls_back_to_30_days(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard', ['range' => 365]))->assertViewHas('days', 30);
    }

    public function test_low_stock_and_waiting_orders_are_flagged(): void
    {
        Product::factory()->withStock(2)->create(['name' => 'Bombai Litchi']);
        Order::factory()->status(OrderStatus::Pending)->create();

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertSee('Bombai Litchi')
            ->assertSee('2 left')
            ->assertSee('1</strong> pending order to review', false);
    }

    public function test_ranges_cut_off_exactly_at_midnight_bangladesh_time(): void
    {
        $this->assertSame('Asia/Dhaka', config('app.timezone'));

        $this->order(100, '2026-12-05 23:59:59');
        $this->order(200, '2026-12-06 00:00:00');
        $this->order(400, '2026-12-12 23:59:59');

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard', ['range' => 7]));

        $this->assertSame(600.0, (float) $response->viewData('current')['sales'], '7 days = 6 Dec 00:00 to 12 Dec 23:59:59');
        $this->assertSame(100.0, (float) $response->viewData('previous')['sales'], 'The day before belongs to the previous period');
        $days = collect($response->viewData('dailySales'));
        $this->assertSame('2026-12-06', $days->first()['date']->toDateString());
        $this->assertSame('2026-12-12', $days->last()['date']->toDateString());
        $this->assertSame(400.0, (float) $days->last()['sales']);
    }
}
