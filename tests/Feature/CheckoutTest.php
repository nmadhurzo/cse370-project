<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\DeliveryZone;
use App\Models\District;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function customerWithAddress(int $deliveryCharge = 60): array
    {
        $user = User::factory()->create();
        $zone = DeliveryZone::factory()->create(['charge' => $deliveryCharge]);
        $district = District::factory()->for($zone)->create(['name' => 'Dhaka']);
        $address = Address::factory()->default()->for($user)->for($district)->create([
            'recipient_name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'address_line' => 'House 12, Road 5',
            'area' => 'Dhanmondi',
        ]);

        return [$user, $address];
    }

    private function addToCart(User $user, Product $product, int $quantity): CartItem
    {
        $cart = $user->cart()->firstOrCreate();

        return CartItem::factory()->for($cart)->for($product)->create(['quantity' => $quantity]);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('checkout.create'))->assertRedirect(route('login'));
    }

    public function test_empty_cart_goes_back_to_the_cart(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('checkout.create'))
            ->assertRedirect(route('cart.index'));
    }

    public function test_cart_with_problems_cannot_reach_checkout(): void
    {
        [$user] = $this->customerWithAddress();
        $this->addToCart($user, Product::factory()->withStock(1)->create(), 3);

        $this->actingAs($user)
            ->get(route('checkout.create'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('cart');
    }

    public function test_checkout_page_shows_addresses_payment_methods_and_total(): void
    {
        [$user] = $this->customerWithAddress(60);
        $this->addToCart($user, Product::factory()->withStock()->create(['name' => 'Chinigura Rice', 'price' => 180]), 2);

        $this->actingAs($user)
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('Chinigura Rice')
            ->assertSee('Dhanmondi, Dhaka')
            ->assertSee(['Cash on Delivery', 'bKash', 'Nagad'])
            ->assertSee('৳420');
    }

    public function test_placing_a_cash_on_delivery_order(): void
    {
        [$user, $address] = $this->customerWithAddress(60);
        $rice = Product::factory()->withStock(10)->create(['name' => 'Chinigura Rice', 'price' => 180, 'unit' => '1 kg']);
        $honey = Product::factory()->withStock(5)->create(['name' => 'Khalisha Honey', 'price' => 650]);
        $this->addToCart($user, $rice, 2);
        $this->addToCart($user, $honey, 1);

        $response = $this->actingAs($user)->post(route('checkout.store'), [
            'address_id' => $address->id,
            'payment_method' => 'cod',
            'notes' => 'Call before delivery',
        ]);

        $order = Order::sole();
        $response->assertRedirect(route('orders.show', $order));

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('1010.00', $order->subtotal);
        $this->assertSame('60.00', $order->delivery_charge);
        $this->assertSame('1070.00', $order->total);
        $this->assertSame('Rahim Uddin', $order->shipping_name);
        $this->assertSame('Dhanmondi', $order->shipping_area);
        $this->assertSame('Dhaka', $order->shipping_district);
        $this->assertSame('Call before delivery', $order->notes);
        $this->assertMatchesRegularExpression('/^ORD-\d{6}-[A-Z0-9]{5}$/', $order->order_number);

        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_name' => 'Chinigura Rice', 'unit' => '1 kg', 'unit_price' => 180, 'quantity' => 2]);
        $this->assertSame(8, $rice->inventory->fresh()->quantity);
        $this->assertSame(4, $honey->inventory->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $order->id, 'product_id' => $rice->id, 'type' => StockMovementType::Sale->value, 'quantity_change' => -2, 'quantity_after' => 8]);

        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'pending', 'changed_by' => $user->id]);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'method' => 'cod', 'status' => 'pending', 'amount' => 1070]);
        $this->assertSame(0, $user->cartItemCount());
    }

    public function test_order_keeps_its_price_when_the_product_price_changes_later(): void
    {
        [$user, $address] = $this->customerWithAddress();
        $product = Product::factory()->withStock()->create(['price' => 100]);
        $this->addToCart($user, $product, 1);

        $this->actingAs($user)->post(route('checkout.store'), ['address_id' => $address->id, 'payment_method' => 'cod']);
        $product->update(['price' => 150]);

        $this->assertSame('100.00', Order::sole()->items->sole()->unit_price);
    }

    public function test_mobile_banking_orders_go_to_the_payment_screen(): void
    {
        [$user, $address] = $this->customerWithAddress();
        $this->addToCart($user, Product::factory()->withStock()->create(), 1);

        $response = $this->actingAs($user)->post(route('checkout.store'), ['address_id' => $address->id, 'payment_method' => 'bkash']);

        $order = Order::sole();
        $response->assertRedirect(route('payments.simulate', $order));
        $this->assertSame(PaymentMethod::Bkash, $order->latestPayment->method);
        $this->assertSame(PaymentStatus::Pending, $order->latestPayment->status);
    }

    public function test_stock_that_ran_out_since_adding_to_cart_stops_the_order(): void
    {
        [$user, $address] = $this->customerWithAddress();
        $product = Product::factory()->withStock(5)->create(['name' => 'Bombai Litchi']);
        $this->addToCart($user, $product, 3);
        $product->inventory->update(['quantity' => 2]);

        $this->actingAs($user)
            ->post(route('checkout.store'), ['address_id' => $address->id, 'payment_method' => 'cod'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors(['cart' => 'Only 2 Bombai Litchi left, but your cart has 3.']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(2, $product->inventory->fresh()->quantity);
        $this->assertSame(3, $user->cartItemCount());
    }

    public function test_hidden_products_stop_the_order(): void
    {
        [$user, $address] = $this->customerWithAddress();
        $product = Product::factory()->withStock()->inactive()->create(['name' => 'Old Ghee']);
        $this->addToCart($user, $product, 1);

        $this->actingAs($user)
            ->post(route('checkout.store'), ['address_id' => $address->id, 'payment_method' => 'cod'])
            ->assertSessionHasErrors(['cart' => 'Old Ghee is no longer sold.']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_another_customers_address_cannot_be_used(): void
    {
        [$user] = $this->customerWithAddress();
        $this->addToCart($user, Product::factory()->withStock()->create(), 1);
        $someoneElsesAddress = Address::factory()->create();

        $this->actingAs($user)
            ->post(route('checkout.store'), ['address_id' => $someoneElsesAddress->id, 'payment_method' => 'cod'])
            ->assertSessionHasErrors('address_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_payment_method_must_be_one_we_offer(): void
    {
        [$user, $address] = $this->customerWithAddress();
        $this->addToCart($user, Product::factory()->withStock()->create(), 1);

        $this->actingAs($user)
            ->post(route('checkout.store'), ['address_id' => $address->id, 'payment_method' => 'paypal'])
            ->assertSessionHasErrors('payment_method');
    }

    public function test_customer_can_view_their_order(): void
    {
        [$user, $address] = $this->customerWithAddress();
        $this->addToCart($user, Product::factory()->withStock()->create(['name' => 'Deshi Eggs']), 1);
        $this->actingAs($user)->post(route('checkout.store'), ['address_id' => $address->id, 'payment_method' => 'cod']);
        $order = Order::sole();

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Deshi Eggs')
            ->assertSee('Order placed')
            ->assertSee('Cash on Delivery');
    }

    public function test_customers_cannot_view_other_customers_orders(): void
    {
        $order = Order::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('orders.show', $order))
            ->assertForbidden();
    }
}
