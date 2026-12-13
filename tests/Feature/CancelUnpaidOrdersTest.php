<?php

namespace Tests\Feature;

use App\Actions\CompleteSimulatedPayment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Schedule;
use Tests\TestCase;

class CancelUnpaidOrdersTest extends TestCase
{
    use RefreshDatabase;

    private function orderPlacedHoursAgo(int $hours, PaymentMethod $method = PaymentMethod::Bkash, PaymentStatus $paymentStatus = PaymentStatus::Pending): Order
    {
        $order = Order::factory()->create(['placed_at' => now()->subHours($hours), 'total' => 500]);
        Payment::factory()->for($order)->create(['method' => $method, 'status' => $paymentStatus, 'amount' => 500, 'transaction_id' => null, 'paid_at' => null]);

        return $order;
    }

    public function test_unpaid_online_orders_past_the_limit_are_cancelled_and_restocked(): void
    {
        $product = Product::factory()->withStock(7)->create();
        $order = $this->orderPlacedHoursAgo(25);
        OrderItem::factory()->for($order)->for($product)->create(['quantity' => 3]);

        $this->artisan('orders:cancel-unpaid')->expectsOutput('Cancelled 1 unpaid order.')->assertSuccessful();

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame(PaymentStatus::Cancelled, $order->latestPayment->status);
        $this->assertSame(10, $product->inventory->fresh()->quantity);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status' => 'cancelled',
            'changed_by' => null,
            'note' => 'Cancelled automatically · not paid within 24 hours',
        ]);
    }

    public function test_failed_online_payments_past_the_limit_are_cancelled_too(): void
    {
        $order = $this->orderPlacedHoursAgo(30, PaymentMethod::Nagad, PaymentStatus::Failed);

        $this->artisan('orders:cancel-unpaid')->assertSuccessful();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_recent_paid_and_cash_on_delivery_orders_are_left_alone(): void
    {
        $recent = $this->orderPlacedHoursAgo(23);
        $cod = $this->orderPlacedHoursAgo(48, PaymentMethod::CashOnDelivery);
        $paid = $this->orderPlacedHoursAgo(48, PaymentMethod::Bkash, PaymentStatus::Paid);
        $confirmed = Order::factory()->status(OrderStatus::Confirmed)->create(['placed_at' => now()->subDays(3)]);
        Payment::factory()->for($confirmed)->create(['method' => PaymentMethod::Bkash, 'status' => PaymentStatus::Pending]);

        $this->artisan('orders:cancel-unpaid')->expectsOutput('Cancelled 0 unpaid orders.');

        foreach ([$recent, $cod, $paid] as $order) {
            $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        }
        $this->assertSame(OrderStatus::Confirmed, $confirmed->fresh()->status);
    }

    public function test_switching_to_cash_on_delivery_keeps_the_order(): void
    {
        $order = $this->orderPlacedHoursAgo(30, PaymentMethod::Bkash, PaymentStatus::Failed);
        Payment::factory()->for($order)->create(['method' => PaymentMethod::CashOnDelivery, 'status' => PaymentStatus::Pending, 'transaction_id' => null, 'paid_at' => null]);

        $this->artisan('orders:cancel-unpaid');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_the_limit_comes_from_config_or_the_option(): void
    {
        config(['store.unpaid_online_order_hours' => 2]);
        $order = $this->orderPlacedHoursAgo(3);

        $this->artisan('orders:cancel-unpaid', ['--hours' => 4]);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);

        $this->artisan('orders:cancel-unpaid');
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_paying_after_cancellation_changes_nothing(): void
    {
        $order = $this->orderPlacedHoursAgo(25);
        $this->artisan('orders:cancel-unpaid');

        $payment = app(CompleteSimulatedPayment::class)->handle($order->fresh(), '01712345678', true);

        $this->assertSame(PaymentStatus::Cancelled, $payment->status);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_customers_see_the_pay_by_deadline(): void
    {
        $order = $this->orderPlacedHoursAgo(2);
        $deadline = $order->placed_at->copy()->addHours(24)->format('j M, g:i a');

        $this->actingAs($order->user)->get(route('orders.show', $order))->assertSee("Pay by {$deadline}");
        $this->actingAs($order->user)->get(route('payments.simulate', $order))->assertSee($deadline);
    }

    public function test_command_runs_hourly(): void
    {
        $event = collect(Schedule::events())->first(fn ($event) => str_contains($event->command, 'orders:cancel-unpaid'));

        $this->assertNotNull($event);
        $this->assertSame('0 * * * *', $event->expression);
    }

    public function test_cut_off_is_exactly_24_hours_after_placing(): void
    {
        Date::setTestNow('2026-12-12 10:00:00');
        $justInTime = Order::factory()->create(['placed_at' => '2026-12-11 10:00:01']);
        Payment::factory()->for($justInTime)->create(['method' => PaymentMethod::Bkash, 'status' => PaymentStatus::Pending, 'transaction_id' => null, 'paid_at' => null]);
        $expired = $this->orderPlacedHoursAgo(24);

        $this->artisan('orders:cancel-unpaid');

        $this->assertSame(OrderStatus::Pending, $justInTime->fresh()->status);
        $this->assertSame(OrderStatus::Cancelled, $expired->fresh()->status);
        $this->assertSame('11 Dec, 10:00 am', Order::factory()->make(['placed_at' => '2026-12-10 10:00:00'])->placed_at->addDay()->format('j M, g:i a'));
    }
}
