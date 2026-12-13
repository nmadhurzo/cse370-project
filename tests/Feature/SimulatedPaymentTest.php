<?php

namespace Tests\Feature;

use App\Actions\CompleteSimulatedPayment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimulatedPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function orderAwaiting(PaymentMethod $method = PaymentMethod::Bkash): Order
    {
        $order = Order::factory()->create(['total' => 1070]);
        Payment::factory()->for($order)->create(['method' => $method, 'status' => PaymentStatus::Pending, 'amount' => 1070, 'transaction_id' => null, 'paid_at' => null]);

        return $order;
    }

    public function test_payment_screen_is_clearly_a_simulation(): void
    {
        $order = $this->orderAwaiting(PaymentMethod::Nagad);

        $this->actingAs($order->user)
            ->get(route('payments.simulate', $order))
            ->assertOk()
            ->assertSee('Nagad')
            ->assertSee('simulated')
            ->assertSee('৳1,070')
            ->assertDontSee('PIN"', false);
    }

    public function test_confirming_marks_the_payment_paid_and_confirms_the_order(): void
    {
        $order = $this->orderAwaiting();

        $this->actingAs($order->user)
            ->post(route('payments.complete', $order), ['decision' => 'confirm', 'payer_phone' => '+88 01812-345678'])
            ->assertRedirect(route('orders.show', $order));

        $payment = $order->latestPayment()->first();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame('01812345678', $payment->payer_phone);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{10}$/', $payment->transaction_id);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'confirmed']);
    }

    public function test_confirming_needs_a_valid_wallet_number(): void
    {
        $order = $this->orderAwaiting();

        $this->actingAs($order->user)
            ->post(route('payments.complete', $order), ['decision' => 'confirm', 'payer_phone' => '12345'])
            ->assertSessionHasErrors('payer_phone');

        $this->assertSame(PaymentStatus::Pending, $order->latestPayment()->first()->status);
    }

    public function test_cancelling_marks_the_payment_failed_and_keeps_the_order_pending(): void
    {
        $order = $this->orderAwaiting();

        $this->actingAs($order->user)
            ->post(route('payments.complete', $order), ['decision' => 'cancel'])
            ->assertRedirect(route('orders.show', $order));

        $payment = $order->latestPayment()->first();
        $this->assertSame(PaymentStatus::Failed, $payment->status);
        $this->assertNull($payment->payer_phone);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_after_a_failure_the_customer_can_switch_to_cash_on_delivery(): void
    {
        $order = $this->orderAwaiting();
        $order->latestPayment->update(['status' => PaymentStatus::Failed]);

        $this->actingAs($order->user)
            ->post(route('orders.payments.store', $order), ['payment_method' => 'cod'])
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(2, $order->payments()->count());
        $this->assertSame(PaymentMethod::CashOnDelivery, $order->latestPayment()->first()->method);
    }

    public function test_switching_method_while_one_is_pending_cancels_the_old_attempt(): void
    {
        $order = $this->orderAwaiting(PaymentMethod::Bkash);

        $this->actingAs($order->user)
            ->post(route('orders.payments.store', $order), ['payment_method' => 'nagad'])
            ->assertRedirect(route('payments.simulate', $order));

        $this->assertSame(1, $order->payments()->where('status', 'cancelled')->count());
        $this->assertSame(PaymentMethod::Nagad, $order->latestPayment()->first()->method);
    }

    public function test_a_paid_order_cannot_be_paid_again(): void
    {
        $order = $this->orderAwaiting();
        $this->actingAs($order->user)->post(route('payments.complete', $order), ['decision' => 'confirm', 'payer_phone' => '01712345678']);

        $this->post(route('payments.complete', $order), ['decision' => 'confirm', 'payer_phone' => '01712345678'])->assertForbidden();
        $this->post(route('orders.payments.store', $order), ['payment_method' => 'cod'])->assertForbidden();
        $this->get(route('payments.simulate', $order))->assertRedirect(route('orders.show', $order));
        $this->assertSame(1, $order->payments()->count());
    }

    public function test_cash_on_delivery_orders_have_no_payment_screen(): void
    {
        $order = $this->orderAwaiting(PaymentMethod::CashOnDelivery);

        $this->actingAs($order->user)->get(route('payments.simulate', $order))->assertRedirect(route('orders.show', $order));
        $this->post(route('payments.complete', $order), ['decision' => 'confirm', 'payer_phone' => '01712345678'])->assertForbidden();
    }

    public function test_customers_cannot_pay_for_other_customers_orders(): void
    {
        $order = $this->orderAwaiting();

        $this->actingAs(User::factory()->create());
        $this->get(route('payments.simulate', $order))->assertForbidden();
        $this->post(route('payments.complete', $order), ['decision' => 'confirm', 'payer_phone' => '01712345678'])->assertForbidden();
        $this->post(route('orders.payments.store', $order), ['payment_method' => 'cod'])->assertForbidden();
    }

    public function test_payment_method_cannot_change_once_the_shop_has_confirmed_the_order(): void
    {
        foreach ([OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Delivered] as $status) {
            $order = $this->orderAwaiting(PaymentMethod::CashOnDelivery);
            $order->update(['status' => $status]);

            $this->actingAs($order->user)
                ->post(route('orders.payments.store', $order), ['payment_method' => 'bkash'])
                ->assertForbidden();

            $this->assertSame(PaymentMethod::CashOnDelivery, $order->latestPayment()->first()->method);
            $this->assertSame(1, $order->payments()->count());
        }
    }

    public function test_a_second_confirmation_does_not_record_the_payment_again(): void
    {
        $order = $this->orderAwaiting();
        $completePayment = app(CompleteSimulatedPayment::class);

        $first = $completePayment->handle($order, '01712345678', true);
        $second = $completePayment->handle($order, '01898765432', true);

        $this->assertSame($first->transaction_id, $second->transaction_id);
        $this->assertSame('01712345678', $order->latestPayment()->first()->payer_phone);
        $this->assertSame(1, $order->statusHistories()->where('status', 'confirmed')->count());
    }
}
