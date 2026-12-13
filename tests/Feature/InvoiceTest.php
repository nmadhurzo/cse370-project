<?php

namespace Tests\Feature;

use App\Actions\IssueInvoice;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function renderInvoice(Order $order): string
    {
        $invoice = app(IssueInvoice::class)->handle($order);
        $order->load(['items', 'latestPayment', 'user']);

        return view('invoices.pdf', ['order' => $order, 'invoice' => $invoice])->render();
    }

    public function test_customer_gets_their_invoice_as_a_pdf(): void
    {
        $order = Order::factory()->create();
        OrderItem::factory()->for($order)->create();

        $response = $this->actingAs($order->user)->get(route('orders.invoice', $order));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('inline', $response->headers->get('content-disposition'));
    }

    public function test_download_option_sends_it_as_an_attachment_named_after_the_invoice(): void
    {
        $order = Order::factory()->create();

        $response = $this->actingAs($order->user)->get(route('orders.invoice', [$order, 'download' => 1]));

        $number = $order->invoice()->value('invoice_number');
        $response->assertOk();
        $this->assertStringContainsString("attachment; filename={$number}.pdf", $response->headers->get('content-disposition'));
    }

    public function test_invoice_numbers_run_in_sequence_and_never_change(): void
    {
        Date::setTestNow('2026-12-12 10:00:00');
        [$first, $second] = Order::factory()->count(2)->create();
        $issue = app(IssueInvoice::class);

        $this->assertSame('INV-2026-000001', $issue->handle($first)->invoice_number);
        $this->assertSame('INV-2026-000002', $issue->handle($second)->invoice_number);
        $this->assertSame('INV-2026-000001', $issue->handle($first->fresh())->invoice_number);
        $this->assertSame(2, Invoice::count());
    }

    public function test_numbering_restarts_each_year(): void
    {
        Date::setTestNow('2026-12-31 23:00:00');
        app(IssueInvoice::class)->handle(Order::factory()->create());

        Date::setTestNow('2027-01-01 09:00:00');
        $this->assertSame('INV-2027-000001', app(IssueInvoice::class)->handle(Order::factory()->create())->invoice_number);
    }

    public function test_invoice_lists_items_totals_and_address(): void
    {
        $order = Order::factory()->create([
            'subtotal' => 1010, 'delivery_charge' => 60, 'total' => 1070,
            'shipping_name' => 'Rahim Uddin', 'shipping_area' => 'Dhanmondi', 'shipping_district' => 'Dhaka',
        ]);
        OrderItem::factory()->for($order)->create(['product_id' => null, 'product_name' => 'Chinigura Rice', 'unit' => '1 kg', 'unit_price' => 180, 'quantity' => 2]);
        Payment::factory()->for($order)->create(['method' => PaymentMethod::CashOnDelivery, 'status' => PaymentStatus::Pending, 'transaction_id' => null, 'paid_at' => null]);

        $html = $this->renderInvoice($order);

        foreach (['Chinigura Rice', 'Tk 180.00', 'Tk 360.00', 'Tk 1,010.00', 'Tk 60.00', 'Tk 1,070.00', 'Rahim Uddin', 'Dhanmondi, Dhaka', $order->order_number, 'Please pay in cash on delivery.'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('CANCELLED', $html);
    }

    public function test_paid_invoice_shows_the_transaction(): void
    {
        $order = Order::factory()->status(OrderStatus::Confirmed)->create();
        $payment = Payment::factory()->for($order)->paidVia(PaymentMethod::Bkash)->create();

        $html = $this->renderInvoice($order);

        $this->assertStringContainsString('bKash (simulated)', $html);
        $this->assertStringContainsString($payment->transaction_id, $html);
        $this->assertStringContainsString('Nothing to pay on delivery.', $html);
    }

    public function test_cancelled_order_invoice_is_stamped(): void
    {
        $order = Order::factory()->status(OrderStatus::Cancelled)->create();

        $html = $this->renderInvoice($order);

        $this->assertStringContainsString('CANCELLED', $html);
        $this->assertStringContainsString('This order was cancelled.', $html);
    }

    public function test_customers_cannot_get_other_customers_invoices(): void
    {
        $order = Order::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('orders.invoice', $order))
            ->assertForbidden();

        $this->assertSame(0, Invoice::count());
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('orders.invoice', Order::factory()->create()))->assertRedirect(route('login'));
    }
}
